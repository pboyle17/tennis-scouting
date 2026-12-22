<?php

namespace Tests\Feature;

use App\Jobs\SyncTeamFromUstaJob;
use App\Jobs\SyncTeamMatchesFromUstaJob;
use App\Models\Court;
use App\Models\League;
use App\Models\Player;
use App\Models\TennisMatch;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UstaSyncJobsTest extends TestCase
{
    use RefreshDatabase;

    private const LINK = 'https://tennislink.usta.com/Leagues/Main/StatsAndStandings.aspx?t=5&par1=ABC123&par2=2027&par3=0';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.usta.session_cookie' => 'test-cookie']);
        Cache::flush();
    }

    private function fixture(string $name): string
    {
        return file_get_contents(__DIR__ . '/../Fixtures/usta/' . $name);
    }

    private function fakeFlight(): void
    {
        Http::fake([
            '*par3=4*' => Http::response($this->fixture('match_schedule.html')),
            '*par3=5*' => Http::response($this->fixture('match_summary.html')),
            '*par3=6*' => Http::response($this->fixture('roster.html')),
        ]);
    }

    private function league(): League
    {
        $league = League::create(['name' => 'WMI FWL A18&O 3.5 M (5C8P)', 'usta_link' => self::LINK]);
        foreach (['WH Erb', 'MVS Spear', 'MVC Tenace', 'PY Carnes', 'PTC Tarnow'] as $club) {
            $league->teams()->create(['name' => "{$club} FWL A18-3.5M"]);
        }

        return $league->fresh();
    }

    private function team(League $league, string $club): Team
    {
        return $league->teams->firstWhere('name', "{$club} FWL A18-3.5M");
    }

    public function test_matches_job_creates_matches_with_home_away_scores_and_location(): void
    {
        $this->fakeFlight();
        $league = $this->league();

        (new SyncTeamMatchesFromUstaJob($league))->handle(app(\App\Services\UstaLeagueScrapingService::class));

        $this->assertSame(3, TennisMatch::count());
        $match = TennisMatch::where('usta_match_id', 1012123285)->first();
        $this->assertSame($this->team($league, 'WH Erb')->id, $match->home_team_id);
        $this->assertSame($this->team($league, 'MVS Spear')->id, $match->away_team_id);
        $this->assertSame([1, 4], [$match->home_score, $match->away_score]);
        $this->assertSame('West Hills Athletic Club', $match->location);
        $this->assertSame('2026-09-13 14:00:00', $match->start_time->format('Y-m-d H:i:s'));
        $this->assertNull($league->fresh()->last_schedule_sync_status);

        // A second run updates in place
        (new SyncTeamMatchesFromUstaJob($league))->handle(app(\App\Services\UstaLeagueScrapingService::class));
        $this->assertSame(3, TennisMatch::count());
    }

    public function test_matches_job_adopts_a_tennis_record_match_and_corrects_its_orientation(): void
    {
        $this->fakeFlight();
        $league = $this->league();
        $erb = $this->team($league, 'WH Erb');
        $spear = $this->team($league, 'MVS Spear');

        // TennisRecord guessed the opposite home/away
        $existing = TennisMatch::create([
            'league_id' => $league->id, 'home_team_id' => $spear->id, 'away_team_id' => $erb->id,
            'start_time' => '2026-09-13 00:00:00', 'external_id' => 555,
        ]);

        (new SyncTeamMatchesFromUstaJob($league))->handle(app(\App\Services\UstaLeagueScrapingService::class));

        $this->assertSame(3, TennisMatch::count());
        $existing->refresh();
        $this->assertSame(1012123285, (int) $existing->usta_match_id);
        $this->assertSame(555, $existing->external_id);
        $this->assertSame([$erb->id, $spear->id], [$existing->home_team_id, $existing->away_team_id]);
    }

    public function test_matches_job_leaves_orientation_and_score_alone_once_courts_are_synced(): void
    {
        $this->fakeFlight();
        $league = $this->league();
        $erb = $this->team($league, 'WH Erb');
        $spear = $this->team($league, 'MVS Spear');

        $existing = TennisMatch::create([
            'league_id' => $league->id, 'home_team_id' => $spear->id, 'away_team_id' => $erb->id,
            'start_time' => '2026-09-13 14:00:00', 'home_score' => 4, 'away_score' => 1,
        ]);
        Court::create(['tennis_match_id' => $existing->id, 'court_type' => 'singles', 'court_number' => 1, 'home_score' => 1, 'away_score' => 0]);

        (new SyncTeamMatchesFromUstaJob($league))->handle(app(\App\Services\UstaLeagueScrapingService::class));

        $existing->refresh();
        $this->assertSame([$spear->id, $erb->id], [$existing->home_team_id, $existing->away_team_id]);
        $this->assertSame([4, 1], [$existing->home_score, $existing->away_score]);
        $this->assertSame(1012123285, (int) $existing->usta_match_id);
    }

    public function test_matches_job_can_be_limited_to_one_team(): void
    {
        $this->fakeFlight();
        $league = $this->league();

        (new SyncTeamMatchesFromUstaJob($league, $this->team($league, 'PTC Tarnow')->id))->handle(app(\App\Services\UstaLeagueScrapingService::class));

        $this->assertSame([1012123261], TennisMatch::pluck('usta_match_id')->map(fn($id) => (int) $id)->all());
    }

    public function test_matches_job_warns_about_teams_missing_from_the_league(): void
    {
        $this->fakeFlight();
        $league = $this->league();
        $this->team($league, 'MVS Spear')->delete();

        (new SyncTeamMatchesFromUstaJob($league->fresh()))->handle(app(\App\Services\UstaLeagueScrapingService::class));

        $this->assertSame(2, TennisMatch::count()); // the Erb-Spear match is skipped
        $this->assertSame('warning', $league->fresh()->last_schedule_sync_status);
        $this->assertStringContainsString('MVS Spear FWL A18-3.5M', $league->fresh()->last_schedule_sync_message);
    }

    public function test_matches_job_reports_an_expired_session_without_retrying(): void
    {
        Http::fake(['*' => Http::response('', 302, ['Location' => 'https://tennislink.usta.com/Dashboard/Main/Login.aspx'])]);
        $league = $this->league();

        (new SyncTeamMatchesFromUstaJob($league))->handle(app(\App\Services\UstaLeagueScrapingService::class));

        $this->assertSame('error', $league->fresh()->last_schedule_sync_status);
        $this->assertStringContainsString('session expired', $league->fresh()->last_schedule_sync_message);
        $this->assertSame(0, TennisMatch::count());
    }

    public function test_parses_start_windows_and_noon(): void
    {
        $this->assertSame('2026-10-31 10:00', SyncTeamMatchesFromUstaJob::parseStartTime('10/31/2026', '10:00 AM / 12:00 NOON')->format('Y-m-d H:i'));
        $this->assertSame('2026-12-12 12:00', SyncTeamMatchesFromUstaJob::parseStartTime('12/12/2026', '12:00 PM')->format('Y-m-d H:i'));
        $this->assertSame('2026-12-12 12:00', SyncTeamMatchesFromUstaJob::parseStartTime('12/12/2026', '12:00 NOON')->format('Y-m-d H:i'));
        $this->assertNull(SyncTeamMatchesFromUstaJob::parseStartTime('garbage', ''));
    }

    public function test_team_job_syncs_roster_matching_existing_players_case_insensitively(): void
    {
        $this->fakeFlight();
        $league = $this->league();
        $tenace = $this->team($league, 'MVC Tenace');

        $kept = Player::create(['first_name' => 'matt', 'last_name' => 'SWARTZ']);
        $stale = Player::create(['first_name' => 'Gone', 'last_name' => 'Player']);
        $tenace->players()->attach([$kept->id, $stale->id]);
        $tenace->forceFill(['last_roster_sync_error' => 'old failure'])->save();

        (new SyncTeamFromUstaJob($tenace))->handle(app(\App\Services\UstaLeagueScrapingService::class));

        $tenace->refresh();
        $this->assertSame(18, $tenace->players()->count());
        $this->assertTrue($tenace->players->contains($kept));
        $this->assertFalse($tenace->players->contains($stale));
        $this->assertSame(1, Player::whereRaw('lower(last_name) = ?', ['swartz'])->count());
        $this->assertNull($tenace->last_roster_sync_error);
    }

    public function test_team_job_updates_dynamic_and_ntrp_ratings_from_tennis_record(): void
    {
        $this->fakeFlight();
        $league = $this->league();
        $tenace = $this->team($league, 'MVC Tenace');
        $tenace->update(['tennis_record_link' => 'https://www.tennisrecord.com/x']);

        $swartz = Player::create(['first_name' => 'Matt', 'last_name' => 'Swartz', 'USTA_rating' => '3.5']);

        $this->mock(\App\Services\TennisRecordScrapingService::class, function ($mock) {
            $mock->shouldReceive('fetchProfileRating')->with('https://www.tennisrecord.com/p')->andReturn(['rating' => 4.0, 'type' => 'C']);
            $mock->shouldReceive('scrapeTeamData')->once()->andReturn(['players' => [
                ['first_name' => 'matt', 'last_name' => 'SWARTZ', 'USTA_dynamic_rating' => '3.612', 'tennis_record_link' => 'https://www.tennisrecord.com/p'],
                ['first_name' => 'Not', 'last_name' => 'OnRoster', 'USTA_dynamic_rating' => '4.0'],
            ]]);
        });

        (new SyncTeamFromUstaJob($tenace))->handle(app(\App\Services\UstaLeagueScrapingService::class));

        $swartz->refresh();
        $this->assertEquals('3.612', $swartz->USTA_dynamic_rating);
        $this->assertNotNull($swartz->tennis_record_last_sync);
        $this->assertEquals('4.0', $swartz->USTA_rating);
        $this->assertSame('C', $swartz->usta_rating_type);
        $this->assertSame(0, Player::where('last_name', 'OnRoster')->count());
        $this->assertSame(18, $tenace->players()->count());
    }

    public function test_dynamic_ratings_are_still_attempted_when_the_usta_roster_step_fails(): void
    {
        $league = $this->league();
        $team = $this->team($league, 'MVC Tenace');
        $team->update(['tennis_record_link' => 'https://www.tennisrecord.com/x']);
        $player = Player::create(['first_name' => 'Matt', 'last_name' => 'Swartz']);
        $team->players()->attach($player->id);

        $usta = $this->mock(\App\Services\UstaLeagueScrapingService::class);
        $usta->shouldReceive('fetchRoster')->andThrow(new \Exception('usta down'));

        $this->mock(\App\Services\TennisRecordScrapingService::class, function ($mock) {
            $mock->shouldReceive('scrapeTeamData')->once()->andReturn(['players' => [
                ['first_name' => 'Matt', 'last_name' => 'Swartz', 'USTA_dynamic_rating' => '3.7'],
            ]]);
        });

        try {
            (new SyncTeamFromUstaJob($team))->handle($usta);
            $this->fail('expected the USTA failure to propagate');
        } catch (\Exception $e) {
            $this->assertSame('usta down', $e->getMessage());
        }

        $this->assertEquals('3.7', $player->fresh()->USTA_dynamic_rating);
        $this->assertSame('usta down', $team->fresh()->last_roster_sync_error);
    }

    public function test_dynamic_rating_failure_does_not_fail_the_roster_sync(): void
    {
        $this->fakeFlight();
        $tenace = $this->team($this->league(), 'MVC Tenace');
        $tenace->update(['tennis_record_link' => 'https://www.tennisrecord.com/x']);

        $this->mock(\App\Services\TennisRecordScrapingService::class, function ($mock) {
            $mock->shouldReceive('scrapeTeamData')->andThrow(new \Exception('blocked'));
        });

        (new SyncTeamFromUstaJob($tenace))->handle(app(\App\Services\UstaLeagueScrapingService::class));

        $tenace->refresh();
        $this->assertSame(18, $tenace->players()->count());
        $this->assertStringContainsString('blocked', $tenace->last_roster_sync_error);
    }

    public function test_team_job_records_an_error_when_the_team_is_not_on_the_roster(): void
    {
        $this->fakeFlight();
        $league = $this->league();
        $erb = $this->team($league, 'WH Erb'); // not in the trimmed roster fixture

        try {
            (new SyncTeamFromUstaJob($erb))->handle(app(\App\Services\UstaLeagueScrapingService::class));
            $this->fail('Expected an exception');
        } catch (\Exception $e) {
            $this->assertStringContainsString('was not found on the USTA flight roster', $e->getMessage());
        }

        $this->assertStringContainsString('was not found', $erb->fresh()->last_roster_sync_error);
    }

    public function test_splits_and_tidies_usta_player_names(): void
    {
        $this->assertSame(['Greg', 'Erb'], SyncTeamFromUstaJob::splitName('GREG ERB'));
        $this->assertSame(['Jaya', 'Kashyap Ketharaju'], SyncTeamFromUstaJob::splitName('Jaya Kashyap Ketharaju'));
        $this->assertSame(['Joe', 'VanDenBoom'], SyncTeamFromUstaJob::splitName('Joe VanDenBoom'));
    }

    public function test_matches_job_adopts_a_rescheduled_match_instead_of_duplicating_it(): void
    {
        $this->fakeFlight();
        $league = $this->league();
        $erb = $this->team($league, 'WH Erb');
        $spear = $this->team($league, 'MVS Spear');

        // TennisRecord still has the old date (USTA says 9/13/2026), unplayed with no courts
        $stale = TennisMatch::create([
            'league_id' => $league->id, 'home_team_id' => $erb->id, 'away_team_id' => $spear->id,
            'start_time' => '2026-08-30 10:00:00',
        ]);

        (new SyncTeamMatchesFromUstaJob($league))->handle(app(\App\Services\UstaLeagueScrapingService::class));

        $this->assertSame(3, TennisMatch::count());
        $stale->refresh();
        $this->assertSame(1012123285, (int) $stale->usta_match_id);
        $this->assertSame('2026-09-13 14:00:00', $stale->start_time->format('Y-m-d H:i:s'));
    }

    public function test_matches_job_adopts_a_rescheduled_match_even_when_the_teams_meet_twice(): void
    {
        // Make the 9/19 Tarnow-Erb row a second Erb-Spear meeting (the first is 9/13)
        $summary = $this->fixture('match_summary.html');
        [$head, $tail] = explode('1012123261', $summary, 2);
        $tail = preg_replace('/PTC Tarnow FWL A18-3\.5M/', '@@HOME@@', $tail, 1);
        $tail = preg_replace('/WH Erb FWL A18-3\.5M/', 'MVS Spear FWL A18-3.5M', $tail, 1);
        $tail = str_replace('@@HOME@@', 'WH Erb FWL A18-3.5M', $tail);
        Http::fake([
            '*par3=4*' => Http::response($this->fixture('match_schedule.html')),
            '*par3=5*' => Http::response($head . '1012123261' . $tail),
            '*par3=6*' => Http::response($this->fixture('roster.html')),
        ]);

        $league = $this->league();
        $erb = $this->team($league, 'WH Erb');
        $spear = $this->team($league, 'MVS Spear');

        // The first meeting is already synced; TennisRecord's second meeting still has its old date
        $first = TennisMatch::create([
            'league_id' => $league->id, 'home_team_id' => $erb->id, 'away_team_id' => $spear->id,
            'start_time' => '2026-09-13 14:00:00', 'usta_match_id' => 1012123285,
        ]);
        $stale = TennisMatch::create([
            'league_id' => $league->id, 'home_team_id' => $erb->id, 'away_team_id' => $spear->id,
            'start_time' => '2026-12-19 16:00:00',
        ]);

        (new SyncTeamMatchesFromUstaJob($league))->handle(app(\App\Services\UstaLeagueScrapingService::class));

        $this->assertSame(1012123261, (int) $stale->fresh()->usta_match_id);
        $this->assertSame('2026-09-19 14:00:00', $stale->fresh()->start_time->format('Y-m-d H:i:s'));
        $this->assertSame(1012123285, (int) $first->fresh()->usta_match_id);
        $this->assertSame(2, TennisMatch::whereIn('home_team_id', [$erb->id])->where('away_team_id', $spear->id)->count());
    }

    public function test_matches_job_does_not_adopt_a_played_match_from_another_date(): void
    {
        $this->fakeFlight();
        $league = $this->league();
        $erb = $this->team($league, 'WH Erb');
        $spear = $this->team($league, 'MVS Spear');

        $played = TennisMatch::create([
            'league_id' => $league->id, 'home_team_id' => $erb->id, 'away_team_id' => $spear->id,
            'start_time' => '2026-08-30 10:00:00', 'home_score' => 3, 'away_score' => 2,
        ]);
        Court::create(['tennis_match_id' => $played->id, 'court_type' => 'singles', 'court_number' => 1, 'home_score' => 1, 'away_score' => 0]);

        (new SyncTeamMatchesFromUstaJob($league))->handle(app(\App\Services\UstaLeagueScrapingService::class));

        $this->assertNull($played->fresh()->usta_match_id);
        $this->assertSame(4, TennisMatch::count());
    }
}
