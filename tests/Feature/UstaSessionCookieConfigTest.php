<?php

namespace Tests\Feature;

use App\Exceptions\UstaSessionExpiredException;
use App\Models\Configuration;
use App\Services\UstaLeagueScrapingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UstaSessionCookieConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_and_edit_forms_have_the_cookie_field(): void
    {
        $config = Configuration::create(['jwt' => 'jwt-value', 'usta_session_cookie' => 'a=1; b=2']);

        $this->get(route('configurations.create'))->assertOk()->assertSee('name="usta_session_cookie"', false);
        $this->get(route('configurations.edit', $config->id))->assertOk()->assertSee('a=1; b=2');
        $this->get(route('configurations.index'))->assertOk()->assertSee('USTA Session Cookie');
    }

    public function test_cookie_is_saved_on_create_and_update_and_tidied(): void
    {
        $this->post(route('configurations.store'), ['jwt' => 'j', 'usta_session_cookie' => "Cookie: a=1;\r\n b=2 "])
            ->assertRedirect(route('configurations.index'));

        $config = Configuration::first();
        $this->assertSame('a=1; b=2', $config->usta_session_cookie);

        $this->put(route('configurations.update', $config->id), ['jwt' => 'j', 'usta_session_cookie' => 'c=3'])->assertRedirect();
        $this->assertSame('c=3', $config->fresh()->usta_session_cookie);

        // Clearing the field removes it; the JWT is untouched
        $this->put(route('configurations.update', $config->id), ['jwt' => 'j2', 'usta_session_cookie' => ''])->assertRedirect();
        $this->assertNull($config->fresh()->usta_session_cookie);
        $this->assertSame('j2', $config->fresh()->jwt);
    }

    public function test_service_sends_the_saved_cookie_in_preference_to_the_env_fallback(): void
    {
        config(['services.usta.session_cookie' => 'from=env']);
        Configuration::create(['jwt' => 'j', 'usta_session_cookie' => 'from=config-page']);
        Http::fake(['*' => Http::response('<html></html>')]);

        (new UstaLeagueScrapingService())->fetchScorecard(1);

        Http::assertSent(fn(Request $request) => $request->header('Cookie') === ['from=config-page']);
    }

    public function test_service_falls_back_to_the_env_cookie(): void
    {
        config(['services.usta.session_cookie' => 'from=env']);
        Http::fake(['*' => Http::response('<html></html>')]);

        (new UstaLeagueScrapingService())->fetchScorecard(1);

        Http::assertSent(fn(Request $request) => $request->header('Cookie') === ['from=env']);
    }

    public function test_service_says_where_to_add_a_missing_cookie(): void
    {
        config(['services.usta.session_cookie' => null]);

        $this->expectException(UstaSessionExpiredException::class);
        $this->expectExceptionMessage('Configurations page');

        (new UstaLeagueScrapingService())->fetchScorecard(1);
    }

    public function test_adding_a_configuration_updates_the_existing_one_and_keeps_blank_values(): void
    {
        $existing = Configuration::create(['jwt' => 'real-jwt', 'usta_session_cookie' => 'a=1']);

        $this->get(route('configurations.create'))->assertOk()->assertSee('real-jwt')->assertSee('a=1');

        // Blank JWT keeps the current one; the new cookie replaces the old
        $this->post(route('configurations.store'), ['jwt' => '', 'usta_session_cookie' => 'b=2'])->assertRedirect(route('configurations.index'));

        $this->assertSame(1, Configuration::count());
        $this->assertSame(['real-jwt', 'b=2'], [$existing->fresh()->jwt, $existing->fresh()->usta_session_cookie]);

        // Blank cookie keeps the current cookie
        $this->post(route('configurations.store'), ['jwt' => 'newer-jwt', 'usta_session_cookie' => ''])->assertRedirect();
        $this->assertSame(['newer-jwt', 'b=2'], [$existing->fresh()->jwt, $existing->fresh()->usta_session_cookie]);
    }

    public function test_first_configuration_still_needs_a_jwt(): void
    {
        $this->post(route('configurations.store'), ['jwt' => '', 'usta_session_cookie' => 'a=1'])->assertSessionHasErrors('jwt');
        $this->assertSame(0, Configuration::count());
    }
}
