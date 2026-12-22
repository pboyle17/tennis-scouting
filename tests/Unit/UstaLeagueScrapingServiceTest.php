<?php

namespace Tests\Unit;

use App\Services\UstaLeagueScrapingService;
use PHPUnit\Framework\TestCase;

class UstaLeagueScrapingServiceTest extends TestCase
{
    private function fixture(string $name): string
    {
        return file_get_contents(__DIR__ . '/../Fixtures/usta/' . $name);
    }

    public function test_parses_match_summary_rows(): void
    {
        $matches = (new UstaLeagueScrapingService('x'))->parseMatchSummary($this->fixture('match_summary.html'));

        $this->assertCount(3, $matches);
        $this->assertSame([
            'external_id' => 1012123285,
            'date' => '9/13/2026',
            'time' => '2:00 PM',
            'home_team' => 'WH Erb FWL A18-3.5M',
            'away_team' => 'MVS Spear FWL A18-3.5M',
            'home_score' => 1,
            'away_score' => 4,
            'home_match_points' => 0,
            'away_match_points' => 1,
            'status' => 'Confirmed by 48 hr rule',
        ], $matches[0]);
    }

    public function test_scorecard_set_scores_are_flipped_onto_home_and_away(): void
    {
        $scorecard = (new UstaLeagueScrapingService('x'))->parseScorecard($this->fixture('scorecard.html'));

        $this->assertSame(['WH Erb FWL A18-3.5M', 'MVS Spear FWL A18-3.5M'], [$scorecard['home_team'], $scorecard['away_team']]);
        $this->assertSame('Confirmed by 48 hr rule', $scorecard['status']);
        $this->assertSame(45.92, $scorecard['game_win_pct']['home']);
        $this->assertCount(5, $scorecard['courts']);

        // 3# doubles 1: printed "5-7 6-2 1-0" from the visiting winners' side
        $doubles = $scorecard['courts'][2];
        $this->assertSame(['doubles', 1, 'away'], [$doubles['court_type'], $doubles['court_number'], $doubles['winner']]);
        $this->assertSame(['Brian Fleckenstein', 'Blake Harrity'], $doubles['home_players']);
        $this->assertSame(['Daniel Spear', 'Tim Ulstad'], $doubles['away_players']);
        $this->assertSame([[7, 5], [2, 6], [0, 1]], array_map(fn($s) => [$s['home_score'], $s['away_score']], $doubles['sets']));

        $this->assertSame('Timed Match', $scorecard['courts'][0]['result_type']);
        $this->assertSame('2:00 pm', $scorecard['courts'][0]['start_time']);

        $homeGames = array_sum(array_map(fn($c) => array_sum(array_column($c['sets'], 'home_score')), $scorecard['courts']));
        $awayGames = array_sum(array_map(fn($c) => array_sum(array_column($c['sets'], 'away_score')), $scorecard['courts']));
        $this->assertSame(45.92, round(100 * $homeGames / ($homeGames + $awayGames), 2));
    }

    public function test_parses_partial_postback_body(): void
    {
        $body = '5|updatePanel|panelA|hello|3|hiddenField|__VIEWSTATE|a|b|';
        $parts = (new UstaLeagueScrapingService('x'))->parseDelta($body);

        $this->assertSame([['updatePanel', 'panelA', 'hello'], ['hiddenField', '__VIEWSTATE', 'a|b']], $parts);
    }
}
