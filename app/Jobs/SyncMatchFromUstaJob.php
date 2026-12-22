<?php

namespace App\Jobs;

use App\Exceptions\UstaSessionExpiredException;
use App\Models\Court;
use App\Models\CourtPlayer;
use App\Models\Player;
use App\Models\Team;
use App\Models\TennisMatch;
use App\Services\UstaLeagueScrapingService;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Rebuilds a match's courts, players and set scores from its TennisLink scorecard (by usta_match_id).
 * USTA counterpart of SyncMatchFromTennisRecordJob, and stores results the same way: a court's score is
 * the sets each side won, a match tiebreak counts as a set, and a defaulted court keeps its 6-0 6-0 sets
 * with is_default set and players recorded only for the side that played.
 */
class SyncMatchFromUstaJob implements ShouldQueue
{
    use Batchable, Queueable;

    public $timeout = 300;
    public $tries = 3;

    /** Players already resolved while building this match, by lowercase "first last" and team */
    private array $players = [];

    public function __construct(protected TennisMatch $match)
    {
    }

    public function handle(UstaLeagueScrapingService $usta): void
    {
        $match = $this->match;

        if (!$match->usta_match_id) {
            Log::warning("Match {$match->id} has no USTA match id");

            return;
        }

        try {
            $scorecard = $usta->fetchScorecard($match->usta_match_id);
            $match->load(['homeTeam', 'awayTeam']);

            $this->alignOrientation($scorecard);

            // Not played or not yet entered: leave whatever courts we already have
            if (empty($scorecard['courts'])) {
                Log::info("USTA scorecard for match {$match->id} has no courts yet");

                return;
            }

            // Keep each court player's rating snapshot while their court's result is unchanged
            $oldCourts = $match->courts()->with('courtPlayers')->get();
            $oldScores = $oldCourts->mapWithKeys(fn($c) => [$this->courtKey($c->court_type, $c->court_number) => [$c->home_score, $c->away_score]]);
            $oldRatings = [];
            foreach ($oldCourts as $court) {
                foreach ($court->courtPlayers as $courtPlayer) {
                    $oldRatings[$this->courtKey($court->court_type, $court->court_number) . "_{$courtPlayer->player_id}_{$courtPlayer->team_id}"] = $courtPlayer->only(['utr_singles_rating', 'utr_doubles_rating', 'usta_dynamic_rating']);
                }
            }

            // In a transaction so a scorecard that parses to nothing can't wipe results we already have
            DB::transaction(function () use ($match, $scorecard, $oldCourts, $oldScores, $oldRatings) {
                $match->courts()->delete();

                foreach ($scorecard['courts'] as $courtData) {
                    $this->buildCourt($courtData, $oldScores, $oldRatings);
                }

                if ($oldCourts->isNotEmpty() && $match->courts()->count() === 0) {
                    throw new \Exception("USTA scorecard had no usable court results; keeping the {$oldCourts->count()} existing courts");
                }

                $this->updateMatchScore();
            });

            Log::info("Synced match {$match->id} from USTA", [
                'courts' => $match->courts()->count(),
                'home_score' => $match->home_score,
                'away_score' => $match->away_score,
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to sync match {$match->id} from USTA: {$e->getMessage()}", ['usta_match_id' => $match->usta_match_id, 'trace' => $e->getTraceAsString()]);

            // Retrying can't fix an expired session; the cookie has to be replaced first
            if ($e instanceof UstaSessionExpiredException) {
                $this->fail($e);

                return;
            }
            throw $e;
        }
    }

    /**
     * The scorecard says definitively which team is home: swap ours if it was guessed the other way round.
     */
    private function alignOrientation(array $scorecard): void
    {
        $match = $this->match;
        $same = fn(?string $a, ?string $b) => $a !== null && $b !== null && self::normalize($a) === self::normalize($b);

        if ($same($scorecard['home_team'], $match->homeTeam->name) && $same($scorecard['away_team'], $match->awayTeam->name)) {
            return;
        }

        if ($same($scorecard['home_team'], $match->awayTeam->name) && $same($scorecard['away_team'], $match->homeTeam->name)) {
            $match->update(['home_team_id' => $match->away_team_id, 'away_team_id' => $match->home_team_id]);
            $match->load(['homeTeam', 'awayTeam']);
            Log::info("Corrected home/away for match {$match->id} to match the USTA scorecard");

            return;
        }

        throw new \Exception("USTA scorecard teams ({$scorecard['home_team']} v {$scorecard['away_team']}) don't match this match's teams");
    }

    private function buildCourt(array $courtData, $oldScores, array $oldRatings): void
    {
        $winner = $courtData['winner'];
        $isDefault = strcasecmp((string) $courtData['result_type'], 'Default') === 0;

        if (empty($courtData['sets']) && !$winner) {
            return;
        }

        [$homeSets, $awaySets] = $this->setsWon($courtData['sets'], $winner);

        $court = Court::create([
            'tennis_match_id' => $this->match->id,
            'court_type' => $courtData['court_type'],
            'court_number' => $courtData['court_number'],
            'home_score' => $homeSets,
            'away_score' => $awaySets,
            'is_default' => $isDefault,
        ]);

        foreach ($courtData['sets'] as $set) {
            $court->courtSets()->create(['set_number' => $set['set_number'], 'home_score' => $set['home_score'], 'away_score' => $set['away_score']]);
        }

        $key = $this->courtKey($courtData['court_type'], $courtData['court_number']);
        $unchanged = ($oldScores[$key] ?? null) === [$homeSets, $awaySets];

        foreach ([['home', $this->match->homeTeam], ['away', $this->match->awayTeam]] as [$side, $team]) {
            foreach ($courtData["{$side}_players"] as $name) {
                $player = $this->resolvePlayer($name, $team);
                $ratings = $unchanged ? ($oldRatings["{$key}_{$player->id}_{$team->id}"] ?? null) : null;

                CourtPlayer::create([
                    'court_id' => $court->id,
                    'player_id' => $player->id,
                    'team_id' => $team->id,
                    'won' => $winner === $side,
                    'utr_singles_rating' => $ratings ? $ratings['utr_singles_rating'] : $player->utr_singles_rating,
                    'utr_doubles_rating' => $ratings ? $ratings['utr_doubles_rating'] : $player->utr_doubles_rating,
                    'usta_dynamic_rating' => $ratings ? $ratings['usta_dynamic_rating'] : $player->USTA_dynamic_rating,
                ]);
            }
        }
    }

    /**
     * Sets each side won. A set nobody won (a timed match's 6-6) goes to the court's winner, and when
     * the sets are still level the winner takes the court 2-0: timed matches are decided on total games.
     */
    private function setsWon(array $sets, ?string $winner): array
    {
        $home = $away = $tied = 0;
        foreach ($sets as $set) {
            if ($set['home_score'] > $set['away_score']) {
                $home++;
            } elseif ($set['away_score'] > $set['home_score']) {
                $away++;
            } else {
                $tied++;
            }
        }

        if ($winner === 'home') {
            $home += $tied;
        } elseif ($winner === 'away') {
            $away += $tied;
        }

        if ($winner && $home === $away) {
            return $winner === 'home' ? [2, 0] : [0, 2];
        }
        if ($winner === 'home' && $home < $away) {
            return [2, 0];
        }
        if ($winner === 'away' && $away < $home) {
            return [0, 2];
        }
        if (empty($sets) && $winner) {
            return $winner === 'home' ? [1, 0] : [0, 1];
        }

        return [$home, $away];
    }

    /**
     * Names come as typed into TennisLink ("GREG ERB"). Look on the team's roster first, then anyone with
     * that name; create the player if there's no one so the court isn't dropped. Roster membership is
     * left to the roster sync.
     */
    private function resolvePlayer(string $fullName, Team $team): Player
    {
        [$first, $last] = SyncTeamFromUstaJob::splitName($fullName);
        $cacheKey = mb_strtolower("{$first} {$last}") . "|{$team->id}";

        return $this->players[$cacheKey] ??= $this->findPlayer($first, $last, $team) ?? Player::create(['first_name' => $first, 'last_name' => $last]);
    }

    private function findPlayer(string $first, string $last, Team $team): ?Player
    {
        $byName = fn($query) => $query->whereRaw('lower(first_name) = ?', [mb_strtolower($first)])->whereRaw('lower(last_name) = ?', [mb_strtolower($last)]);

        return $byName($team->players())->first() ?? $byName(Player::query())->first();
    }

    private function updateMatchScore(): void
    {
        $homeWins = $awayWins = 0;
        foreach ($this->match->courts()->get() as $court) {
            if ($court->home_score > $court->away_score) {
                $homeWins++;
            } elseif ($court->away_score > $court->home_score) {
                $awayWins++;
            }
        }

        $this->match->update(['home_score' => $homeWins, 'away_score' => $awayWins]);
    }

    private function courtKey(string $type, int $number): string
    {
        return "{$type}_{$number}";
    }

    private static function normalize(string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim($name)));
    }
}
