<?php

namespace App\Console\Commands;

use App\Exceptions\UstaSessionExpiredException;
use App\Services\UstaLeagueScrapingService;
use Illuminate\Console\Command;

class UstaFlightCommand extends Command
{
    protected $signature = 'usta:flight
        {flight : Flight link (as stored in a league usta_link) or the search token from the TennisLink page URL (the "s=" value after the #)}
        {--scorecards : Also fetch every played match\'s scorecard (courts, players, set scores)}
        {--json= : Write the full result to this JSON file}';

    protected $description = 'Read a USTA TennisLink flight\'s matches (needs USTA_SESSION_COOKIE)';

    public function handle(UstaLeagueScrapingService $usta): int
    {
        try {
            $flight = $this->argument('flight');
            $link = str_starts_with($flight, 'http') ? $flight : $usta->shareLinkForToken($flight);
            $this->line("Flight link (store this as the league USTA link): {$link}");

            $result = $usta->fetchFlight($link);

            if ($this->option('scorecards')) {
                foreach ($result['matches'] as &$match) {
                    if (!$match['home_score'] && !$match['away_score']) {
                        continue;
                    }
                    $match['scorecard'] = $usta->fetchScorecard($match['external_id']);
                    usleep(500_000);
                }
                unset($match);
            }
        } catch (UstaSessionExpiredException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("{$result['flight']['name']} ({$result['flight']['league']})");
        $this->table(
            ['Match', 'Date', 'Time', 'Home', 'Away', 'Score', 'Status', 'Location'],
            array_map(fn($m) => [
                $m['external_id'], $m['date'], $m['time'], $m['home_team'], $m['away_team'],
                $m['home_score'] === null ? '-' : "{$m['home_score']}-{$m['away_score']}",
                $m['status'], $m['location'],
            ], $result['matches'])
        );

        if ($path = $this->option('json')) {
            file_put_contents($path, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            $this->line("Wrote {$path}");
        }

        return self::SUCCESS;
    }
}
