<?php

namespace Tests\Feature;

use App\Models\Player;
use App\Services\LineupPredictor;
use Tests\TestCase;

class LineupPredictorTest extends TestCase
{
    private function player(int $id, string $name, ?float $singles, ?float $doubles, ?float $usta = null): Player
    {
        $p = new Player(['first_name' => $name, 'last_name' => 'X', 'utr_singles_rating' => $singles, 'utr_doubles_rating' => $doubles, 'USTA_dynamic_rating' => $usta]);
        $p->id = $id;

        return $p;
    }

    private function single(int $id, int $wins, int $losses): array
    {
        return ['player_id' => $id, 'is_team' => false, 'wins' => $wins, 'losses' => $losses, 'total' => $wins + $losses];
    }

    private function pair(array $ids, int $wins, int $losses): array
    {
        return ['player_ids' => $ids, 'is_team' => true, 'wins' => $wins, 'losses' => $losses, 'total' => $wins + $losses];
    }

    public function test_court_counts_come_from_history_with_defaults(): void
    {
        $stats = [
            ['court_type' => 'singles', 'court_number' => '1'],
            ['court_type' => 'singles', 'court_number' => '2'],
            ['court_type' => 'singles', 'court_number' => '3'],
            ['court_type' => 'doubles', 'court_number' => '1'],
        ];

        $this->assertSame([3, 1], LineupPredictor::courtCounts($stats));
        $this->assertSame([2, 3], LineupPredictor::courtCounts([]));
    }

    public function test_likely_lineup_uses_each_players_most_played_court_without_reusing_anyone(): void
    {
        $roster = collect([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11])->map(fn($id) => $this->player($id, "P{$id}", 4.0 + $id / 10, 4.0));

        $stats = [
            // Player 1 has mostly played #1, but also appears at #2; the best total keeps him at #1
            ['court_type' => 'singles', 'court_number' => '1', 'players' => [$this->single(1, 3, 1), $this->single(2, 1, 0)]],
            ['court_type' => 'singles', 'court_number' => '2', 'players' => [$this->single(1, 1, 0), $this->single(2, 2, 1)]],
            ['court_type' => 'doubles', 'court_number' => '1', 'players' => [$this->pair([3, 4], 2, 1)]],
            // Pair 3/4 also played #2, but they can't play twice; 5/6 takes it
            ['court_type' => 'doubles', 'court_number' => '2', 'players' => [$this->pair([3, 4], 2, 0), $this->pair([5, 6], 1, 1)]],
            // Player 99 left the team, so that pair is ignored
            ['court_type' => 'doubles', 'court_number' => '3', 'players' => [$this->pair([7, 99], 3, 0), $this->pair([8, 9], 1, 0)]],
        ];

        $rows = (new LineupPredictor())->likelyLineup($stats, $roster, 2, 3);

        $ids = fn($row) => array_column($row['players'], 'id');
        $this->assertSame([1], $ids($rows[0]));
        $this->assertSame([2], $ids($rows[1]));
        $this->assertSame([3, 4], $ids($rows[2]));
        $this->assertSame([5, 6], $ids($rows[3]));
        $this->assertSame([8, 9], $ids($rows[4]));
        $this->assertSame(4, $rows[0]['appearances']);
        // Each row carries the average rating of its player or pair, by UTR and by USTA dynamic rating
        $this->assertEqualsWithDelta(4.1, $rows[0]['rating_utr'], 0.001);
        $this->assertNull($rows[0]['rating_usta']);
        $this->assertEqualsWithDelta(4.0, $rows[2]['rating_utr'], 0.001);
        $this->assertSame(5, $rows[0]['history_total']);
    }

    public function test_likely_lineup_leaves_positions_without_history_empty(): void
    {
        $roster = collect([$this->player(1, 'A', 4.0, 4.0)]);

        $rows = (new LineupPredictor())->likelyLineup([], $roster, 2, 3);

        $this->assertCount(5, $rows);
        $this->assertSame([], $rows[0]['players']);
        $this->assertNull($rows[0]['share']);
    }

    public function test_best_utr_lineup_maximises_total_rating_and_stacks_the_courts(): void
    {
        $roster = collect([
            $this->player(1, 'Ace', 6.0, 5.0),
            $this->player(2, 'Second', 5.5, 5.4),
            $this->player(3, 'D3', 4.0, 5.6),
            $this->player(4, 'D4', 4.0, 5.5),
            $this->player(5, 'D5', 4.0, 5.2),
            $this->player(6, 'D6', 4.0, 5.1),
            $this->player(7, 'D7', 4.0, 5.0),
            $this->player(8, 'D8', 4.0, 4.9),
            $this->player(9, 'D9', 4.0, 4.0),
            $this->player(10, 'Unrated', null, null),
        ]);

        $rows = (new LineupPredictor())->bestLineup($roster, 2, 3);

        $this->assertSame([1], array_column($rows[0]['players'], 'id'));
        $this->assertSame([2], array_column($rows[1]['players'], 'id'));
        $this->assertSame([3, 4], array_column($rows[2]['players'], 'id'));
        $this->assertSame([5, 6], array_column($rows[3]['players'], 'id'));
        $this->assertSame([7, 8], array_column($rows[4]['players'], 'id'));
        $this->assertEqualsWithDelta(5.55, $rows[2]['rating'], 0.001);
    }

    public function test_best_lineup_by_usta_uses_the_dynamic_rating_for_every_court(): void
    {
        // UTR says Ace is best, but by USTA dynamic rating Zed is
        $roster = collect([
            $this->player(1, 'Ace', 6.0, 6.0, 3.0),
            $this->player(2, 'Zed', 4.0, 4.0, 4.5),
            $this->player(3, 'Mid', 5.0, 5.0, 3.8),
            $this->player(4, 'Low', 5.0, 5.0, 3.2),
            $this->player(5, 'Unrated', 5.0, 5.0, null),
        ]);

        $usta = (new LineupPredictor())->bestLineup($roster, 1, 1, 'usta');
        $utr = (new LineupPredictor())->bestLineup($roster, 1, 1);

        $this->assertSame([2], array_column($usta[0]['players'], 'id'));
        $this->assertSame(4.5, $usta[0]['rating']);
        $this->assertSame([3, 4], array_column($usta[1]['players'], 'id'));
        $this->assertEqualsWithDelta(3.5, $usta[1]['rating'], 0.001);
        $this->assertSame([1], array_column($utr[0]['players'], 'id'));
        // Players carry both ratings so the page can switch without another request
        $this->assertSame(4.5, $usta[0]['players'][0]['usta']);
        $this->assertSame(4.0, $usta[0]['players'][0]['utr']);
    }

    public function test_for_team_returns_the_likely_lineup_and_both_best_lineups(): void
    {
        $roster = collect([$this->player(1, 'A', 5.0, 5.0, 4.0), $this->player(2, 'B', 4.0, 4.0, 4.5)]);

        $result = (new LineupPredictor())->forTeam([], $roster);

        $this->assertSame(['likely', 'best_utr', 'best_usta'], array_keys($result));
        $this->assertCount(5, $result['best_usta']);
    }

    public function test_best_utr_lineup_copes_with_too_few_rated_players(): void
    {
        $roster = collect([$this->player(1, 'Only', 5.0, 5.0)]);

        $rows = (new LineupPredictor())->bestLineup($roster, 2, 3);

        $this->assertCount(5, $rows);
        $this->assertSame([1], array_column($rows[0]['players'], 'id'));
        $this->assertSame([], $rows[1]['players']);
        $this->assertSame([], $rows[2]['players']);
        $this->assertNull($rows[2]['rating']);
    }

    public function test_projected_lineups_section_renders(): void
    {
        $roster = collect([$this->player(1, 'Ace', 6.0, 5.0, 3.1), $this->player(2, 'Bo', 5.0, 5.0, 3.2), $this->player(3, 'Cy', 5.0, 5.0, 3.3)]);
        $stats = [['court_type' => 'singles', 'court_number' => '1', 'players' => [$this->single(1, 2, 1)]]];
        $lineups = (new LineupPredictor())->forTeam($stats, $roster);

        $html = view('tennis-matches.partials.lineup-predictions', [
            'lineupTeams' => [['name' => 'Home FWL', 'lineups' => $lineups], ['name' => 'Away FWL', 'lineups' => $lineups]],
        ])->render();

        $this->assertStringContainsString('Projected Lineups', $html);
        $this->assertStringContainsString('Most likely (history)', $html);
        $this->assertStringContainsString('Best by UTR', $html);
        $this->assertStringContainsString('Best by USTA dynamic rating', $html);
        $this->assertStringContainsString('data-basis-button="usta"', $html);
        $this->assertStringContainsString('(3.10)', $html);
        // The history table's last column is the rating (switchable), and the percentage is gone
        $this->assertStringNotContainsString('%)', $html);
        $this->assertStringContainsString('>3.10<', $html);
        // No availability panel unless the page passes a match to rule players out of
        $this->assertStringNotContainsString('Availability', $html);
        $this->assertStringContainsString('3 of 3', $html);
        $this->assertStringContainsString('Ace X', $html);
    }
}
