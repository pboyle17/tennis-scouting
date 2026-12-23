<?php

namespace App\Services;

use App\Models\Player;
use Illuminate\Support\Collection;

/**
 * Builds two lineups for a team from its current roster: the one it is most likely to field, judged by who
 * has played each court position before, and the strongest one on current UTR ratings.
 */
class LineupPredictor
{
    private const DEFAULT_SINGLES = 2;
    private const DEFAULT_DOUBLES = 3;

    /** Candidates tried per court position in the history search (keeps the search small). */
    private const CANDIDATES_PER_COURT = 8;

    /**
     * Everything the lineup section needs for one team: the likely lineup, plus the best lineup by UTR and by USTA dynamic rating.
     *
     * @param  array  $courtStats  the team's court stats (calculateTeamCourtStats())
     * @param  Collection<int, Player>  $roster
     * @param  array<int>  $unavailableIds  players ruled out of this match; they stay on the roster but aren't considered
     */
    public function forTeam(array $courtStats, Collection $roster, array $unavailableIds = []): array
    {
        $roster = $roster->reject(fn($player) => in_array($player->id, $unavailableIds))->values();
        [$singlesCount, $doublesCount] = self::courtCounts($courtStats);

        return [
            'likely' => $this->likelyLineup($courtStats, $roster, $singlesCount, $doublesCount),
            'best_utr' => $this->bestLineup($roster, $singlesCount, $doublesCount, 'utr'),
            'best_usta' => $this->bestLineup($roster, $singlesCount, $doublesCount, 'usta'),
        ];
    }

    /**
     * How many singles and doubles courts a match has, from the team's court history
     * (falls back to the usual 2 singles / 3 doubles when there is none).
     *
     * @return array{0: int, 1: int}
     */
    public static function courtCounts(array $courtStats): array
    {
        $singles = $doubles = 0;
        foreach ($courtStats as $stat) {
            $number = (int) $stat['court_number'];
            if ($stat['court_type'] === 'singles') {
                $singles = max($singles, $number);
            } else {
                $doubles = max($doubles, $number);
            }
        }

        return [$singles ?: self::DEFAULT_SINGLES, $doubles ?: self::DEFAULT_DOUBLES];
    }

    /**
     * The lineup most likely to be fielded: for every court position, who has played there most often,
     * choosing the combination with the highest total share of past appearances where nobody plays twice.
     * Only players on the current roster are used. Positions with no usable history come back empty.
     *
     * @param  array  $courtStats  TennisMatchController::calculateTeamCourtStats() output
     * @param  Collection<int, Player>  $roster
     */
    public function likelyLineup(array $courtStats, Collection $roster, int $singlesCount, int $doublesCount): array
    {
        $rosterById = $roster->keyBy('id');
        $positions = $this->positions($singlesCount, $doublesCount);

        // Options per position: each past player/pair still on the roster, most appearances first
        $options = [];
        foreach ($positions as $i => [$type, $number]) {
            $stat = collect($courtStats)->first(fn($s) => $s['court_type'] === $type && (int) $s['court_number'] === $number);
            $entries = collect($stat['players'] ?? []);
            $historyTotal = $entries->sum('total');

            $options[$i] = $entries
                ->map(fn($e) => [
                    'ids' => array_map('intval', $e['is_team'] ? $e['player_ids'] : [$e['player_id']]),
                    'appearances' => (int) $e['total'],
                    'wins' => (int) $e['wins'],
                    'losses' => (int) $e['losses'],
                    'share' => $historyTotal > 0 ? $e['total'] / $historyTotal : 0,
                    'history_total' => (int) $historyTotal,
                ])
                ->filter(fn($o) => collect($o['ids'])->every(fn($id) => $rosterById->has($id)))
                ->sortByDesc('appearances')
                ->take(self::CANDIDATES_PER_COURT)
                ->values()
                ->all();
        }

        $best = ['score' => -1.0, 'appearances' => -1, 'picks' => []];
        $this->searchHistory($options, 0, [], [], 0.0, 0, $best);

        $rows = [];
        foreach ($positions as $i => [$type, $number]) {
            $pick = $best['picks'][$i] ?? null;
            $players = $pick ? $this->describePlayers($pick['ids'], $rosterById, $type) : [];
            $rows[] = [
                'court_type' => $type,
                'court_number' => $number,
                'players' => $players,
                // Average rating of the player (singles) or pair (doubles), null unless everyone in it is rated
                'rating_utr' => $this->averageRating($players, 'utr'),
                'rating_usta' => $this->averageRating($players, 'usta'),
                'appearances' => $pick['appearances'] ?? 0,
                'history_total' => $pick['history_total'] ?? 0,
                'share' => $pick ? $pick['share'] * 100 : null,
                'wins' => $pick['wins'] ?? 0,
                'losses' => $pick['losses'] ?? 0,
            ];
        }

        return $rows;
    }

    /**
     * Depth-first search over the positions, each taking one of its options or none, so that no player is used twice.
     */
    private function searchHistory(array $options, int $i, array $picks, array $used, float $score, int $appearances, array &$best): void
    {
        if ($i === count($options)) {
            if ($score > $best['score'] || ($score === $best['score'] && $appearances > $best['appearances'])) {
                $best = ['score' => $score, 'appearances' => $appearances, 'picks' => $picks];
            }

            return;
        }

        foreach ($options[$i] as $option) {
            if (array_intersect($option['ids'], $used)) {
                continue;
            }
            $this->searchHistory(
                $options, $i + 1, $picks + [$i => $option], array_merge($used, $option['ids']),
                $score + $option['share'], $appearances + $option['appearances'], $best
            );
        }

        $this->searchHistory($options, $i + 1, $picks, $used, $score, $appearances, $best);
    }

    /**
     * The strongest lineup: choose which players play singles and which pairs play doubles to maximise total
     * rating, then stack the courts (best singles player at #1, best doubles pair at #1).
     * $basis 'utr' rates players by singles UTR for singles and doubles UTR for doubles; 'usta' uses the
     * USTA dynamic rating for both.
     *
     * @param  Collection<int, Player>  $roster
     */
    public function bestLineup(Collection $roster, int $singlesCount, int $doublesCount, string $basis = 'utr'): array
    {
        $singlesRating = fn(Player $p) => self::rating($p, 'singles', $basis);
        $doublesRating = fn(Player $p) => self::rating($p, 'doubles', $basis);

        $singlesRated = $roster->filter(fn($p) => $singlesRating($p) > 0)->values();
        $doublesRated = $roster->filter(fn($p) => $doublesRating($p) > 0);

        $best = null;
        foreach ($this->combinations($singlesRated->all(), min($singlesCount, $singlesRated->count())) as $singlesPick) {
            $pickedIds = array_map(fn($p) => $p->id, $singlesPick);
            $doublesPick = $doublesRated
                ->reject(fn($p) => in_array($p->id, $pickedIds))
                ->sortByDesc($doublesRating)
                ->take($doublesCount * 2)
                ->values();
            $doublesPick = $doublesPick->take(intdiv($doublesPick->count(), 2) * 2);

            $score = array_sum(array_map($singlesRating, $singlesPick)) + $doublesPick->sum($doublesRating);

            if ($best === null || $score > $best['score']) {
                $best = ['score' => $score, 'singles' => $singlesPick, 'doubles' => $doublesPick];
            }
        }

        $rows = [];
        $singles = collect($best['singles'] ?? [])->sortByDesc($singlesRating)->values();
        $doubles = ($best['doubles'] ?? collect())->values();

        for ($n = 1; $n <= $singlesCount; $n++) {
            $player = $singles[$n - 1] ?? null;
            $rows[] = [
                'court_type' => 'singles',
                'court_number' => $n,
                'players' => $player ? [$this->describePlayer($player, 'singles')] : [],
                'rating' => $player ? $singlesRating($player) : null,
            ];
        }

        for ($n = 1; $n <= $doublesCount; $n++) {
            $pair = $doubles->slice(($n - 1) * 2, 2)->values();
            $rows[] = [
                'court_type' => 'doubles',
                'court_number' => $n,
                'players' => $pair->map(fn($p) => $this->describePlayer($p, 'doubles'))->all(),
                'rating' => $pair->count() === 2 ? $pair->avg($doublesRating) : null,
            ];
        }

        return $rows;
    }

    private static function rating(Player $player, string $type, string $basis): float
    {
        if ($basis === 'usta') {
            return (float) $player->USTA_dynamic_rating;
        }

        return (float) ($type === 'singles' ? $player->utr_singles_rating : $player->utr_doubles_rating);
    }

    /**
     * @return array<int, array{0: string, 1: int}>
     */
    private function positions(int $singlesCount, int $doublesCount): array
    {
        $positions = [];
        for ($n = 1; $n <= $singlesCount; $n++) {
            $positions[] = ['singles', $n];
        }
        for ($n = 1; $n <= $doublesCount; $n++) {
            $positions[] = ['doubles', $n];
        }

        return $positions;
    }

    private function describePlayers(array $ids, Collection $rosterById, string $type): array
    {
        return array_map(fn($id) => $this->describePlayer($rosterById[$id], $type), $ids);
    }

    private function averageRating(array $players, string $key): ?float
    {
        $ratings = array_column($players, $key);

        return $players && count(array_filter($ratings)) === count($players) ? array_sum($ratings) / count($players) : null;
    }

    /**
     * A player as shown in a lineup row: UTR for the court type and USTA dynamic rating (null when unrated).
     */
    private function describePlayer(Player $player, string $type): array
    {
        $utr = self::rating($player, $type, 'utr');
        $usta = self::rating($player, $type, 'usta');

        return [
            'id' => $player->id,
            'name' => $this->name($player),
            'utr' => $utr > 0 ? $utr : null,
            'usta' => $usta > 0 ? $usta : null,
        ];
    }

    private function name(Player $player): string
    {
        return trim($player->first_name . ' ' . $player->last_name);
    }

    /**
     * All k-element combinations of the items (a single empty combination when k is 0).
     */
    private function combinations(array $items, int $k): \Generator
    {
        if ($k === 0) {
            yield [];

            return;
        }

        $count = count($items);
        $indexes = range(0, $k - 1);

        while (true) {
            yield array_map(fn($i) => $items[$i], $indexes);

            $i = $k - 1;
            while ($i >= 0 && $indexes[$i] === $count - $k + $i) {
                $i--;
            }
            if ($i < 0) {
                return;
            }
            $indexes[$i]++;
            for ($j = $i + 1; $j < $k; $j++) {
                $indexes[$j] = $indexes[$j - 1] + 1;
            }
        }
    }
}
