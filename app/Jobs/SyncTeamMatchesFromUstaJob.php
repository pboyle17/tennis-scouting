<?php

namespace App\Jobs;

use App\Exceptions\UstaSessionExpiredException;
use App\Models\League;
use App\Models\TennisMatch;
use App\Services\UstaLeagueScrapingService;
use Carbon\Carbon;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Syncs a league's schedule and results from its flight's Match Summary and Match Schedule tabs on
 * TennisLink, using the league's usta_link. USTA counterpart of SyncTeamMatchesJob; unlike TennisRecord,
 * TennisLink says explicitly which team is home, and one flight page covers every team.
 */
class SyncTeamMatchesFromUstaJob implements ShouldQueue
{
    use Batchable, Queueable;

    public $timeout = 600;
    public $tries = 3;

    public function __construct(protected League $league, protected ?int $teamId = null)
    {
    }

    public function handle(UstaLeagueScrapingService $usta): void
    {
        $league = $this->league;

        try {
            if (!$league->usta_link) {
                throw new \Exception('League does not have a USTA link');
            }

            $flight = $usta->fetchFlight($league->usta_link);

            $teamsByName = $league->teams->keyBy(fn($team) => self::normalize($team->name));
            $unmatchedTeams = [];
            $created = $updated = $skipped = 0;

            // How many of each pair's flight matches we don't have yet (no local match carries their USTA id).
            // When it's exactly one, it can only be a rescheduled match we already know under its old date,
            // even if the pair meets again elsewhere in the flight.
            $knownIds = TennisMatch::where('league_id', $league->id)->whereNotNull('usta_match_id')->pluck('usta_match_id')->map(fn($id) => (string) $id)->flip();
            $unclaimed = [];
            foreach ($flight['matches'] as $matchData) {
                if (isset($knownIds[(string) $matchData['external_id']])) {
                    continue;
                }
                $pair = self::pairKey($teamsByName[self::normalize($matchData['home_team'])]->id ?? 0, $teamsByName[self::normalize($matchData['away_team'])]->id ?? 0);
                $unclaimed[$pair] = ($unclaimed[$pair] ?? 0) + 1;
            }

            foreach ($flight['matches'] as $matchData) {
                $home = $teamsByName[self::normalize($matchData['home_team'])] ?? null;
                $away = $teamsByName[self::normalize($matchData['away_team'])] ?? null;

                if (!$home || !$away) {
                    foreach ([[$home, $matchData['home_team']], [$away, $matchData['away_team']]] as [$team, $name]) {
                        if (!$team) {
                            $unmatchedTeams[$name] = true;
                        }
                    }
                    $skipped++;
                    continue;
                }

                if ($this->teamId && !in_array($this->teamId, [$home->id, $away->id])) {
                    continue;
                }

                $startTime = self::parseStartTime($matchData['date'], $matchData['time']);
                if (!$startTime) {
                    Log::warning('USTA match has an unreadable date/time', $matchData);
                    $skipped++;
                    continue;
                }

                $match = TennisMatch::where(['league_id' => $league->id, 'usta_match_id' => $matchData['external_id']])->first()
                    ?? $this->findMatchFromOtherSource($league, $home->id, $away->id, $startTime, $unclaimed[self::pairKey($home->id, $away->id)] ?? 0);

                // Once courts are synced, they (not this summary) own the score and home/away orientation
                $hasCourts = $match && $match->courts()->exists();

                $attributes = [
                    'usta_match_id' => $matchData['external_id'],
                    'start_time' => $startTime,
                    'location' => $matchData['location'],
                ];

                if (!$hasCourts) {
                    $played = ($matchData['home_score'] ?? 0) + ($matchData['away_score'] ?? 0) > 0;
                    $attributes += [
                        'home_team_id' => $home->id,
                        'away_team_id' => $away->id,
                        'home_score' => $played ? $matchData['home_score'] : null,
                        'away_score' => $played ? $matchData['away_score'] : null,
                    ];
                }

                if ($match) {
                    $match->update($attributes);
                    $updated++;
                } else {
                    TennisMatch::create($attributes + ['league_id' => $league->id, 'home_team_id' => $home->id, 'away_team_id' => $away->id]);
                    $created++;
                }
            }

            // Shown as a notice on the leagues list until the next clean sync (whole-league syncs only)
            if (!$this->teamId) {
                $league->update(empty($unmatchedTeams)
                    ? ['last_schedule_sync_status' => null, 'last_schedule_sync_message' => null]
                    : [
                        'last_schedule_sync_status' => 'warning',
                        'last_schedule_sync_message' => 'USTA schedule has teams not in this league (' . implode(', ', array_keys($unmatchedTeams)) . "); skipped {$skipped} matches.",
                    ]);
            }

            Log::info('USTA schedule sync completed', [
                'league_id' => $league->id,
                'created' => $created,
                'updated' => $updated,
                'skipped' => $skipped,
            ]);
        } catch (\Exception $e) {
            if (!$this->teamId) {
                $league->update([
                    'last_schedule_sync_status' => 'error',
                    'last_schedule_sync_message' => 'USTA schedule sync failed: ' . Str::limit($e->getMessage(), 200),
                ]);
            }
            Log::error('USTA schedule sync failed: ' . $e->getMessage(), ['league_id' => $league->id, 'trace' => $e->getTraceAsString()]);

            // Retrying can't fix an expired session; the cookie has to be replaced first
            if ($e instanceof UstaSessionExpiredException) {
                $this->fail($e);

                return;
            }
            throw $e;
        }
    }

    /**
     * A match already created from TennisRecord: same two teams on the same day, whichever side was
     * guessed as home there. Failing that, a rescheduled match: the only unclaimed unplayed match between
     * the pair, when just one of their flight matches is unclaimed, so it isn't duplicated under its new date.
     */
    private function findMatchFromOtherSource(League $league, int $homeId, int $awayId, Carbon $startTime, int $unclaimedInFlight): ?TennisMatch
    {
        $betweenTeams = fn() => TennisMatch::where('league_id', $league->id)
            ->whereNull('usta_match_id')
            ->where(fn($q) => $q->where(['home_team_id' => $homeId, 'away_team_id' => $awayId])
                ->orWhere(fn($q) => $q->where(['home_team_id' => $awayId, 'away_team_id' => $homeId])));

        $sameDay = $betweenTeams()->whereDate('start_time', $startTime->toDateString())->first();
        if ($sameDay || $unclaimedInFlight !== 1) {
            return $sameDay;
        }

        $candidates = $betweenTeams()->whereDoesntHave('courts')->get();

        return $candidates->count() === 1 ? $candidates->first() : null;
    }

    private static function pairKey(int $a, int $b): string
    {
        return min($a, $b) . '-' . max($a, $b);
    }

    /**
     * "9/19/2026" + "10:00 AM" => Carbon. A time like "10:00 AM / 12:00 NOON" (a start window) uses the first time.
     */
    public static function parseStartTime(string $date, string $time): ?Carbon
    {
        $time = trim(explode('/', $time)[0]);
        $time = preg_replace('/\bNOON\b/i', 'PM', $time);

        foreach (['n/j/Y g:i A', 'n/j/Y'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $format === 'n/j/Y' ? $date : "{$date} {$time}");
                if ($parsed) {
                    return $format === 'n/j/Y' ? $parsed->startOfDay() : $parsed;
                }
            } catch (\Exception) {
                // try the next format
            }
        }

        return null;
    }

    private static function normalize(string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim($name)));
    }
}
