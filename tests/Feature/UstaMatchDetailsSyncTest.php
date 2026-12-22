<?php

namespace Tests\Feature;

use App\Jobs\SyncMatchFromTennisRecordJob;
use App\Jobs\SyncMatchFromUstaJob;
use App\Models\Court;
use App\Models\CourtPlayer;
use App\Models\League;
use App\Models\Player;
use App\Models\TennisMatch;
use App\Models\Team;
use App\Services\UstaLeagueScrapingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UstaMatchDetailsSyncTest extends TestCase
{
    use RefreshDatabase;

    private const LINK = 'https://tennislink.usta.com/Leagues/Main/StatsAndStandings.aspx?t=5&par1=ABC123&par2=2027&par3=0';

    private League $league;
    private Team $erb;
    private Team $spear;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.usta.session_cookie' => 'test-cookie']);
        Http::fake(['*t=7*' => Http::response(file_get_contents(__DIR__ . '/../Fixtures/usta/scorecard.html'))]);

        $this->league = League::create(['name' => 'WMI FWL A18&O 3.5 M (5C8P)', 'usta_link' => self::LINK, 'update_source' => 'usta']);
        $this->erb = $this->league->teams()->create(['name' => 'WH Erb FWL A18-3.5M']);
        $this->spear = $this->league->teams()->create(['name' => 'MVS Spear FWL A18-3.5M']);
    }

    private function match(array $attributes = []): TennisMatch
    {
        return TennisMatch::create($attributes + [
            'league_id' => $this->league->id, 'home_team_id' => $this->erb->id, 'away_team_id' => $this->spear->id,
            'start_time' => '2026-09-13 14:00:00', 'usta_match_id' => 1012123285,
        ]);
    }

    private function sync(TennisMatch $match): void
    {
        (new SyncMatchFromUstaJob($match))->handle(app(UstaLeagueScrapingService::class));
    }

    private function courtSummary(TennisMatch $match): array
    {
        return $match->courts()->with('courtSets')->get()->sortBy(['court_type', 'court_number'])->map(fn($c) => implode(' ', [
            "{$c->court_type}{$c->court_number}", "{$c->home_score}-{$c->away_score}",
            $c->courtSets->sortBy('set_number')->map(fn($s) => "{$s->home_score}-{$s->away_score}")->join(','),
        ]))->values()->all();
    }

    public function test_builds_courts_sets_players_and_score_the_way_tennis_record_stores_them(): void
    {
        $match = $this->match();

        $this->sync($match);

        $match->refresh();
        $this->assertSame([1, 4], [$match->home_score, $match->away_score]);
        $this->assertSame([
            'doubles1 1-2 7-5,2-6,0-1',
            'doubles2 0-2 4-6,3-6',
            'doubles3 0-2 2-6,6-7',
            'singles1 0-2 3-6,6-6', // timed match decided on total games, so the winner takes the court 2-0
            'singles2 2-0 6-3,6-1',
        ], $this->courtSummary($match));

        $doubles = $match->courts()->where(['court_type' => 'doubles', 'court_number' => 1])->first();
        $names = fn($teamId, $won) => $doubles->courtPlayers->where('team_id', $teamId)->where('won', $won)->map(fn($cp) => $cp->player->first_name . ' ' . $cp->player->last_name)->sort()->values()->all();
        $this->assertSame(['Daniel Spear', 'Tim Ulstad'], $names($this->spear->id, true));
        $this->assertSame(['Blake Harrity', 'Brian Fleckenstein'], $names($this->erb->id, false));
        $this->assertSame(0, Court::where('is_default', true)->count());
    }

    public function test_resyncing_replaces_courts_without_duplicating_and_keeps_rating_snapshots(): void
    {
        $match = $this->match();
        $this->sync($match);

        $stout = Player::where('last_name', 'Stout')->first();
        $stout->update(['utr_singles_rating' => 5.5]);
        CourtPlayer::where('player_id', $stout->id)->update(['utr_singles_rating' => 4.25]); // the rating when the match was played

        $this->sync($match->fresh());

        $this->assertSame(5, $match->courts()->count());
        $this->assertSame(16, CourtPlayer::count()); // 3 doubles courts x 4 players + 2 singles courts x 2
        $this->assertSame('4.25', CourtPlayer::where('player_id', $stout->id)->first()->utr_singles_rating);
    }

    public function test_uses_existing_roster_players_matching_case_insensitively(): void
    {
        $existing = Player::create(['first_name' => 'alec', 'last_name' => 'STOUT']);
        $this->erb->players()->attach($existing->id);
        $match = $this->match();

        $this->sync($match);

        $this->assertSame(1, Player::whereRaw('lower(last_name) = ?', ['stout'])->count());
        $this->assertTrue(CourtPlayer::where('player_id', $existing->id)->where('won', true)->exists());
    }

    public function test_corrects_home_away_to_match_the_scorecard_and_recomputes_the_score(): void
    {
        $match = $this->match(['home_team_id' => $this->spear->id, 'away_team_id' => $this->erb->id, 'home_score' => 4, 'away_score' => 1]);

        $this->sync($match);

        $match->refresh();
        $this->assertSame([$this->erb->id, $this->spear->id], [$match->home_team_id, $match->away_team_id]);
        $this->assertSame([1, 4], [$match->home_score, $match->away_score]);
    }

    public function test_rejects_a_scorecard_for_different_teams_and_keeps_existing_courts(): void
    {
        $other = $this->league->teams()->create(['name' => 'PTC Tarnow FWL A18-3.5M']);
        $match = $this->match(['away_team_id' => $other->id]);
        Court::create(['tennis_match_id' => $match->id, 'court_type' => 'singles', 'court_number' => 1, 'home_score' => 2, 'away_score' => 0]);

        $this->expectExceptionMessage("don't match this match's teams");
        try {
            $this->sync($match);
        } finally {
            $this->assertSame(1, $match->courts()->count());
        }
    }

    public function test_leaves_existing_courts_when_the_scorecard_has_none_yet(): void
    {
        // An unplayed match's scorecard has the team header but no court rows
        $unplayed = str_replace('Segmented', 'Hidden', file_get_contents(__DIR__ . '/../Fixtures/usta/scorecard.html'));
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['*t=7*' => Http::response($unplayed)]);

        $match = $this->match(['home_score' => 2, 'away_score' => 3]);
        Court::create(['tennis_match_id' => $match->id, 'court_type' => 'singles', 'court_number' => 1, 'home_score' => 2, 'away_score' => 0]);

        $this->sync($match);

        $this->assertSame(1, $match->courts()->count());
        $this->assertSame([2, 3], [$match->fresh()->home_score, $match->fresh()->away_score]);
    }

    public function test_does_nothing_for_a_match_without_a_usta_match_id(): void
    {
        $match = $this->match(['usta_match_id' => null]);

        $this->sync($match);

        Http::assertNothingSent();
        $this->assertSame(0, $match->courts()->count());
    }

    public function test_league_picks_the_details_job_and_matches_by_source(): void
    {
        Bus::fake();
        $match = $this->match();
        $trOnly = $this->match(['usta_match_id' => null, 'tennis_record_match_link' => 'https://www.tennisrecord.com/m/1', 'start_time' => '2026-10-01 10:00:00']);

        $this->assertInstanceOf(SyncMatchFromUstaJob::class, $this->league->matchSyncJob($match));
        $this->assertSame([$match->id], $this->league->matchesToSyncDetails()->pluck('id')->all());

        $this->league->update(['update_source' => 'tennis_record']);
        $this->assertInstanceOf(SyncMatchFromTennisRecordJob::class, $this->league->fresh()->matchSyncJob($match));
        $this->assertSame([$trOnly->id], $this->league->fresh()->matchesToSyncDetails()->pluck('id')->all());
    }

    public function test_match_page_button_queues_the_usta_job_for_usta_leagues(): void
    {
        Bus::fake();
        $match = $this->match();

        $this->post(route('tennis-matches.syncFromTennisRecord', $match->id))->assertRedirect();

        Bus::assertDispatched(SyncMatchFromUstaJob::class);
        Bus::assertNotDispatched(SyncMatchFromTennisRecordJob::class);
    }

    public function test_league_and_team_buttons_queue_usta_jobs_for_matches_with_usta_ids(): void
    {
        Bus::fake();
        $this->match();
        $this->match(['usta_match_id' => null, 'tennis_record_match_link' => 'https://www.tennisrecord.com/m/1', 'start_time' => '2026-10-01 10:00:00']);

        $this->post(route('leagues.syncMatchDetails', $this->league->id))->assertRedirect();
        Bus::assertDispatchedTimes(SyncMatchFromUstaJob::class, 1);

        $this->post(route('teams.syncMatchDetails', $this->erb->id))->assertRedirect();
        Bus::assertDispatchedTimes(SyncMatchFromUstaJob::class, 2);
        Bus::assertNotDispatched(SyncMatchFromTennisRecordJob::class);
    }
}
