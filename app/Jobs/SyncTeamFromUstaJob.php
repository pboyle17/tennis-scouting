<?php

namespace App\Jobs;

use App\Models\Player;
use App\Models\Team;
use App\Services\UstaLeagueScrapingService;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Syncs a team's roster from its flight's Player Roster tab on TennisLink, using the league's usta_link.
 * USTA counterpart of SyncTeamFromTennisRecordJob.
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
