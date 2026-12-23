<?php

namespace Tests\Feature;

use App\Models\League;
use App\Models\Player;
use App\Models\Team;
use App\Models\TennisMatch;
use App\Services\LineupPredictor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: TennisMatch, 1: Player, 2: Player, 3: Player} home Ace, home Bo, away Cy */
    private function matchWithPlayers(): array
    {
        $league = League::create(['name' => 'L']);
        $home = Team::create(['name' => 'Home FWL A18-3.5M', 'league_id' => $league->id]);
        $away = Team::create(['name' => 'Away FWL A18-3.5M', 'league_id' => $league->id]);
        $match = TennisMatch::create(['league_id' => $league->id, 'home_team_id' => $home->id, 'away_team_id' => $away->id]);

        $ace = Player::create(['first_name' => 'Ace', 'last_name' => 'One', 'utr_singles_rating' => 6.0, 'utr_doubles_rating' => 6.0]);
        $bo = Player::create(['first_name' => 'Bo', 'last_name' => 'Two', 'utr_singles_rating' => 5.0, 'utr_doubles_rating' => 5.0]);
        $cy = Player::create(['first_name' => 'Cy', 'last_name' => 'Three', 'utr_singles_rating' => 5.5, 'utr_doubles_rating' => 5.5]);
        $home->players()->attach([$ace->id, $bo->id]);
        $away->players()->attach($cy->id);

        return [$match, $ace, $bo, $cy];
    }

    public function test_availability_can_be_toggled_for_players_on_either_team(): void
    {
        [$match, $ace, , $cy] = $this->matchWithPlayers();
        $url = fn($player) => route('tennis-matches.setPlayerAvailability', [$match->id, $player->id]);

        $this->postJson($url($ace), ['unavailable' => true])->assertOk()->assertJson(['player_id' => $ace->id, 'unavailable' => true]);
        $this->postJson($url($cy), ['unavailable' => true])->assertOk();
        $this->assertEqualsCanonicalizing([$ace->id, $cy->id], $match->unavailablePlayers()->pluck('players.id')->all());

        // Saving the same state twice doesn't duplicate it, and clearing removes it
        $this->postJson($url($ace), ['unavailable' => true])->assertOk();
        $this->postJson($url($ace), ['unavailable' => false])->assertOk();
        $this->assertSame([$cy->id], $match->unavailablePlayers()->pluck('players.id')->all());
    }

    public function test_players_on_neither_team_cannot_be_toggled(): void
    {
        [$match] = $this->matchWithPlayers();
        $outsider = Player::create(['first_name' => 'Out', 'last_name' => 'Sider']);

        $this->postJson(route('tennis-matches.setPlayerAvailability', [$match->id, $outsider->id]), ['unavailable' => true])->assertNotFound();
    }

    public function test_availability_belongs_to_the_match_not_the_team(): void
    {
        [$match, $ace] = $this->matchWithPlayers();
        $otherMatch = TennisMatch::create(['league_id' => $match->league_id, 'home_team_id' => $match->home_team_id, 'away_team_id' => $match->away_team_id]);

        $this->postJson(route('tennis-matches.setPlayerAvailability', [$match->id, $ace->id]), ['unavailable' => true])->assertOk();

        $this->assertSame(1, $match->unavailablePlayers()->count());
        $this->assertSame(0, $otherMatch->unavailablePlayers()->count());
    }

    public function test_unavailable_players_are_left_out_of_projected_lineups_but_stay_on_the_roster(): void
    {
        [$match, $ace, $bo] = $this->matchWithPlayers();
        $roster = $match->homeTeam->players;

        $lineups = (new LineupPredictor())->forTeam([], $roster, [$ace->id]);

        $ids = collect($lineups['best_utr'])->pluck('players')->flatten(1)->pluck('id')->all();
        $this->assertSame([$bo->id], $ids);
        $this->assertSame(2, $match->homeTeam->players()->count());
    }

    public function test_the_match_page_shows_the_panel_and_the_team_page_does_not(): void
    {
        [$match, $ace] = $this->matchWithPlayers();
        $match->unavailablePlayers()->attach($ace->id);

        // Court history is needed for either page to render its lineup section
        $court = \App\Models\Court::create(['tennis_match_id' => $match->id, 'court_type' => 'singles', 'court_number' => 1, 'home_score' => 1, 'away_score' => 0]);
        \App\Models\CourtPlayer::create(['court_id' => $court->id, 'player_id' => $ace->id, 'team_id' => $match->home_team_id, 'won' => true]);

        $this->get(route('tennis-matches.show', $match->id))
            ->assertOk()
            ->assertSee('Availability for this match', false)
            ->assertSee('(1 out)', false);

        $this->get(route('teams.show', $match->home_team_id))
            ->assertOk()
            ->assertSee('Projected Lineups', false)
            ->assertDontSee('Availability', false)
            ->assertDontSee('data-availability-url', false);
    }
}
