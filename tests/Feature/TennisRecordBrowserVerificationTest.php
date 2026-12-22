<?php

namespace Tests\Feature;

use App\Services\TennisRecordScrapingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TennisRecordBrowserVerificationTest extends TestCase
{
    private const BLOCK_PAGE = "<html><head><title>Browser Verification</title></head><body><script src='/javascript/browser-protection.js'></script></body></html>";

    public function test_fetch_solves_the_challenge_and_retries_with_the_verified_cookie(): void
    {
        Cache::forget('tennis_record.browser_verified_cookie');
        $pageCalls = 0;

        Http::fake(function ($request) use (&$pageCalls) {
            $url = $request->url();

            if (str_contains($url, 'action=challenge')) {
                return Http::response(['token' => 'abc', 'difficulty' => 12]);
            }

            if (str_contains($url, 'action=verify')) {
                $body = json_decode($request->body(), true);
                $hash = hash('sha256', $body['token'] . ':' . $body['counter'], true);
                $valid = $body['token'] === 'abc' && $hash[0] === "\0" && (ord($hash[1]) & 0xF0) === 0;

                return Http::response(['verified' => $valid], 200, ['Set-Cookie' => 'BrowserVerified=good; path=/']);
            }

            $pageCalls++;
            $verified = str_contains($request->header('Cookie')[0] ?? '', 'BrowserVerified=good');

            return Http::response($verified ? '<html><title>Real page</title></html>' : self::BLOCK_PAGE);
        });

        $response = TennisRecordScrapingService::fetch('https://www.tennisrecord.com/adult/teamprofile.aspx?teamname=X');

        $this->assertStringContainsString('Real page', $response->body());
        $this->assertSame(2, $pageCalls);
        $this->assertSame('good', Cache::get('tennis_record.browser_verified_cookie'));

        // The cached cookie is reused: no second challenge.
        TennisRecordScrapingService::fetch('https://www.tennisrecord.com/adult/teamprofile.aspx?teamname=Y');
        $this->assertSame(3, $pageCalls);
    }
}
