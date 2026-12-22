<?php

namespace App\Jobs;

use App\Models\Player;
use App\Models\Team;
use App\Services\TennisRecordScrapingService;
use App\Services\UstaLeagueScrapingService;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Syncs a team's roster from its flight's Player Roster tab on TennisLink, using the league's usta_link.
 * USTA counterpart of SyncTeamFromTennisRecordJob. The roster comes from USTA; the one thing still read
 * from the team's Tennis Record page is each player's dynamic rating.
 */
class SyncTeamFromUstaJob implements ShouldQueue
{
    use Batchable, Queueable;

    public function __construct(protected Team $team)
    {
    }

    public function handle(UstaLeagueScrapingService $usta): void
    {
        $team = $this->team;

        try {
            $flightLink = $team->league?->usta_link;
            if (!$flightLink) {
                throw new \Exception('Team\'s league does not have a USTA link');
            }

            Log::info("Starting team sync from USTA flight: {$flightLink}", ['team_id' => $team->id, 'team_name' => $team->name]);

            // Every team in a league reads the same roster page, so share one fetch between them
            $rosters = Cache::remember('usta_roster_' . md5($flightLink), 300, fn() => $usta->fetchRoster($flightLink));

            $roster = collect($rosters)->first(fn($r) => self::sameName($r['team'], $team->name));
            if (!$roster) {
                throw new \Exception("Team \"{$team->name}\" was not found on the USTA flight roster");
            }
            if (empty($roster['players'])) {
                throw new \Exception('No players found on the USTA roster');
            }

            $currentPlayerIds = $team->players()->pluck('players.id')->all();
            $foundPlayerIds = [];
            $playersAdded = 0;

            foreach ($roster['players'] as $name) {
                $player = $this->findOrCreatePlayer($name);
                $foundPlayerIds[] = $player->id;

                if (!in_array($player->id, $currentPlayerIds)) {
                    $team->players()->attach($player->id);
                    $playersAdded++;
                }
            }

            $playersToRemove = array_diff($currentPlayerIds, $foundPlayerIds);
            if (!empty($playersToRemove)) {
                $team->players()->detach($playersToRemove);
            }

            $team->forceFill(['last_roster_sync_error' => null])->save();

            Log::info("USTA team sync completed", [
                'team_id' => $team->id,
                'team_name' => $team->name,
                'players_added' => $playersAdded,
                'players_removed' => count($playersToRemove),
            ]);
        } catch (\Exception $e) {
            // Shown as a notice on the leagues list until the next successful sync
            $team->forceFill(['last_roster_sync_error' => Str::limit($e->getMessage(), 500)])->save();
            Log::error("USTA team sync failed: " . $e->getMessage(), ['team_id' => $team->id, 'trace' => $e->getTraceAsString()]);
            throw $e;
        } finally {
            // Always refresh dynamic ratings from Tennis Record, even if the USTA roster step failed
            $this->syncDynamicRatings($team);
        }
    }

    /**
     * Reads the team's Tennis Record page for each rostered player's dynamic rating, then each player's Tennis Record
     * profile for their official USTA rating. Roster membership is left alone. A failure here is shown as a notice but doesn't fail the roster sync.
     */
    private function syncDynamicRatings(Team $team): void
    {
        if (!$team->tennis_record_link) {
            return;
        }

        try {
            $teamData = app(TennisRecordScrapingService::class)->scrapeTeamData($team->tennis_record_link);

            $players = $team->players()->get()->keyBy(
                fn(Player $p) => mb_strtolower(trim($p->first_name) . ' ' . trim($p->last_name))
            );

            foreach ($teamData['players'] ?? [] as $playerData) {
                $key = mb_strtolower(trim($playerData['first_name'] ?? '') . ' ' . trim($playerData['last_name'] ?? ''));
                $player = $players->get($key);
                if (!$player) {
                    continue;
                }

                if (!empty($playerData['USTA_dynamic_rating'])) {
                    $player->USTA_dynamic_rating = $playerData['USTA_dynamic_rating'];
                    $player->tennis_record_last_sync = now();
                    $player->save();
                }

                $this->syncUstaRating($player, $playerData['tennis_record_link'] ?? null);
            }
        } catch (\Exception $e) {
            // Don't hide a USTA roster error that is already showing
            if (!$team->fresh()->last_roster_sync_error) {
                $team->forceFill(['last_roster_sync_error' => Str::limit('Dynamic ratings from Tennis Record failed: ' . $e->getMessage(), 500)])->save();
            }
            Log::warning("Dynamic rating sync from Tennis Record failed: " . $e->getMessage(), ['team_id' => $team->id]);
        }
    }

    /**
     * The official USTA rating comes from the player's Tennis Record profile (the USTA site and the team
     * page's NTRP column both lag behind it). A failure for one player is logged and skipped.
     */
    private function syncUstaRating(Player $player, ?string $profileLink): void
    {
        $link = $player->tennis_record_link ?: $profileLink;
        if (!$link) {
            return;
        }

        try {
            $found = app(TennisRecordScrapingService::class)->fetchProfileRating($link);

            if ($found) {
                $player->forceFill([
                    'tennis_record_link' => $link,
                    'USTA_rating' => $found['rating'],
                    'usta_rating_type' => $found['type'],
                    'usta_rating_updated_at' => now(),
                    'tennis_record_last_sync' => now(),
                ])->save();
            }
        } catch (\Exception $e) {
            Log::warning("USTA rating from Tennis Record profile failed for player {$player->id}: " . $e->getMessage());
        }
    }

    /**
     * USTA prints names as entered ("GREG ERB"), so match players case-insensitively and
     * only tidy the casing of names we create.
     */
    private function findOrCreatePlayer(string $fullName): Player
    {
        [$first, $last] = self::splitName($fullName);

        $existing = Player::whereRaw('lower(first_name) = ?', [mb_strtolower($first)])
            ->whereRaw('lower(last_name) = ?', [mb_strtolower($last)])
            ->first();

        return $existing ?? Player::create(['first_name' => $first, 'last_name' => $last]);
    }

    /**
     * "Jaya Kashyap Ketharaju" => ["Jaya", "Kashyap Ketharaju"]; all-caps or all-lowercase names get title case.
     */
    public static function splitName(string $fullName): array
    {
        $fullName = trim(preg_replace('/\s+/', ' ', $fullName));
        if ($fullName === mb_strtoupper($fullName) || $fullName === mb_strtolower($fullName)) {
            $fullName = mb_convert_case($fullName, MB_CASE_TITLE);
        }

        $parts = explode(' ', $fullName, 2);

        return [$parts[0], $parts[1] ?? ''];
    }

    public static function sameName(string $a, string $b): bool
    {
        $normalize = fn($s) => mb_strtolower(preg_replace('/\s+/', ' ', trim($s)));

        return $normalize($a) === $normalize($b);
    }
}
