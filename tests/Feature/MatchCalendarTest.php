<?php

namespace Tests\Feature;

use App\Models\League;
use App\Models\Team;
use App\Models\TennisMatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchCalendarTest extends TestCase
{
    use RefreshDatabase;

    private function match(?string $start): TennisMatch
    {
        $league = League::create(['name' => 'Fall, 2026']);
        $home = Team::create(['name' => 'Home A', 'league_id' => $league->id]);
        $away = Team::create(['name' => 'Away B', 'league_id' => $league->id]);

        return TennisMatch::create(['league_id' => $league->id, 'home_team_id' => $home->id, 'away_team_id' => $away->id, 'start_time' => $start, 'location' => 'Courts; Main St, Fort Wayne']);
    }

    public function test_ics_download_describes_the_match(): void
    {
        $match = $this->match('2027-01-02 10:00:00');

        $response = $this->get(route('tennis-matches.calendar', $match->id))->assertOk();
        $this->assertStringContainsString('text/calendar', $response->headers->get('Content-Type'));
        $body = $response->getContent();
        $this->assertStringContainsString('BEGIN:VEVENT', $body);
        $this->assertStringContainsString('SUMMARY:Home A vs Away B', $body);
        $this->assertStringContainsString('LOCATION:Courts\; Main St\, Fort Wayne', $body);
        $this->assertStringContainsString('DESCRIPTION:League: Fall\, 2026', $body);
        $this->assertMatchesRegularExpression('/DTSTART:\d{8}T\d{6}Z/', $body);
    }

    public function test_no_start_time_means_no_calendar_button(): void
    {
        $match = $this->match(null);

        $this->get(route('tennis-matches.calendar', $match->id))->assertNotFound();
        $this->get(route('tennis-matches.show', $match->id))->assertOk()->assertDontSee('Add to Calendar', false);
    }

    public function test_match_page_offers_both_calendar_links(): void
    {
        $match = $this->match('2027-01-02 10:00:00');

        $this->get(route('tennis-matches.show', $match->id))
            ->assertOk()
            ->assertSee('Add to Calendar', false)
            ->assertSee('calendar.google.com/calendar/render', false);
    }
}
