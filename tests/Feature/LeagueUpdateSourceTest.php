<?php

namespace Tests\Feature;

use App\Jobs\SyncTeamFromTennisRecordJob;
use App\Jobs\SyncTeamFromUstaJob;
use App\Jobs\SyncTeamMatchesFromUstaJob;
use App\Jobs\SyncTeamMatchesJob;
use App\Models\League;
use Illuminate\Bus\PendingBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class LeagueUpdateSourceTest extends TestCase
{
    use RefreshDatabase;

    private const USTA_LINK = 'https://tennislink.usta.com/Leagues/Main/StatsAndStandings.aspx?t=5&par1=ABC123&par2=2027&par3=0';
    private const TR_LINK = 'https://www.tennisrecord.com/adult/league.aspx?flightname=X&year=2027';

    private function league(array $attributes = []): League
    {
        $league = League::create($attributes + ['name' => 'Test League', 'usta_link' => self::USTA_LINK, 'tennis_record_link' => self::TR_LINK]);
        $league->teams()->create(['name' => 'Team A', 'tennis_record_link' => 'https://www.tennisrecord.com/a']);
        $league->teams()->create(['name' => 'Team B']);

        return $league->fresh();
    }

    private function submit(League $league, array $overrides = [])
    {
        return $this->put(route('leagues.update', $league->id), $overrides + [
            'name' => $league->name,
            'usta_link' => $league->usta_link,
            'tennis_record_link' => $league->tennis_record_link,
            'update_source' => 'tennis_record',
        ]);
    }

    public function test_defaults_to_tennis_record(): void
    {
        $this->assertSame('tennis_record', $this->league()->update_source);
    }

    public function test_edit_form_shows_and_saves_the_update_source(): void
    {
        $league = $this->league();

        $this->get(route('leagues.edit', $league->id))
            ->assertOk()
            ->assertSee('name="update_source"', false)
            ->assertSee('<option value="tennis_record" selected', false);

        $this->submit($league, ['update_source' => 'usta'])->assertRedirect(route('leagues.index'));

        $this->assertTrue($league->fresh()->usesUsta());
        $this->get(route('leagues.edit', $league->id))->assertSee('<option value="usta" selected', false);
    }

    public function test_usta_source_needs_a_tennislink_flight_link(): void
    {
        $league = $this->league();

        $this->submit($league, ['update_source' => 'usta', 'usta_link' => 'https://tennislink.usta.com/Leagues/Main/StatsAndStandings.aspx?t=R-3'])
            ->assertSessionHasErrors('usta_link');
        $this->submit($league, ['update_source' => 'usta', 'usta_link' => ''])->assertSessionHasErrors('usta_link');

        $this->assertFalse($league->fresh()->usesUsta());
    }

    public function test_tennis_record_source_needs_a_tennis_record_link(): void
    {
        $league = $this->league();

        $this->submit($league, ['update_source' => 'tennis_record', 'tennis_record_link' => ''])->assertSessionHasErrors('tennis_record_link');
    }

    public function test_rejects_an_unknown_source(): void
    {
        $this->submit($this->league(), ['update_source' => 'carrier_pigeon'])->assertSessionHasErrors('update_source');
    }

    public function test_tennis_record_leagues_still_update_from_tennis_record(): void
    {
        Bus::fake();
        $league = $this->league();

        $this->assertInstanceOf(SyncTeamFromTennisRecordJob::class, $league->rosterSyncJob($league->teams->first()));
        $this->assertInstanceOf(SyncTeamMatchesJob::class, $league->scheduleSyncJob());

        $counts = $league->dispatchUpdate();

        $this->assertSame(1, $counts['teams']); // only the team with a Tennis Record link
        Bus::assertBatched(fn(PendingBatch $batch) => $batch->jobs->count() === 1 && $batch->jobs->first() instanceof SyncTeamFromTennisRecordJob);
    }

    public function test_usta_leagues_update_every_team_from_usta(): void
    {
        Bus::fake();
        $league = $this->league(['update_source' => 'usta']);

        $this->assertInstanceOf(SyncTeamFromUstaJob::class, $league->rosterSyncJob($league->teams->first()));
        $this->assertInstanceOf(SyncTeamMatchesFromUstaJob::class, $league->scheduleSyncJob());

        $counts = $league->dispatchUpdate();

        $this->assertSame(2, $counts['teams']); // teams don't need their own links
        Bus::assertBatched(fn(PendingBatch $batch) => $batch->jobs->count() === 2 && $batch->jobs->every(fn($job) => $job instanceof SyncTeamFromUstaJob));
    }

    public function test_usta_league_without_a_usta_link_syncs_nothing(): void
    {
        Bus::fake();
        $league = $this->league(['update_source' => 'usta', 'usta_link' => null]);

        $this->assertSame(0, $league->dispatchUpdate()['teams']);
        Bus::assertNothingBatched();
    }
}
