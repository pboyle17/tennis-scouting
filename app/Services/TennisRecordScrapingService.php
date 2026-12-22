<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

class TennisRecordScrapingService
{
    private const VERIFIED_COOKIE_CACHE_KEY = 'tennis_record.browser_verified_cookie';

    private const USER_AGENTS = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
    ];

    /**
     * GET a Tennis Record page. If the site answers with its "Browser Verification" page, do what its
     * browser-protection.js does (fetch a challenge, find a SHA-256 proof of work, post it back for a
     * BrowserVerified cookie), cache the cookie, and retry once.
     */
    public static function fetch(string $url, int $timeout = 30, int $connectTimeout = 10, bool $retryServerErrors = false): Response
    {
        $userAgent = self::USER_AGENTS[array_rand(self::USER_AGENTS)];

        $get = function (?string $cookie) use ($url, $timeout, $connectTimeout, $retryServerErrors, $userAgent) {
            $request = self::baseRequest($userAgent, $timeout, $connectTimeout);

            if ($cookie) {
                $request = $request->withHeaders(['Cookie' => 'BrowserVerified=' . $cookie]);
            }

            if ($retryServerErrors) {
                $request = $request->retry(3, 2000, fn($e) => $e instanceof ConnectionException ||
                    ($e instanceof RequestException && $e->response && $e->response->status() >= 500), throw: false);
            }

            return $request->get($url);
        };

        $response = $get(Cache::get(self::VERIFIED_COOKIE_CACHE_KEY));

        if ($response->successful() && self::isBlocked($response->body())) {
            Cache::forget(self::VERIFIED_COOKIE_CACHE_KEY);
            $cookie = self::solveBrowserChallenge($userAgent);
            Cache::put(self::VERIFIED_COOKIE_CACHE_KEY, $cookie, now()->addMinutes(25));
            $response = $get($cookie);
        }

        return $response;
    }

    /**
     * Reads a player's official USTA rating and type (e.g. 4.0, "C") from their Tennis Record profile page.
     * The team page's NTRP column lags behind this, so the profile is the source for USTA ratings.
     * Returns null when the page has no valid rating.
     *
     * @return array{rating: float, type: string}|null
     */
    public function fetchProfileRating(string $profileLink): ?array
    {
        $response = self::fetch($profileLink);

        if (!$response->successful()) {
            throw new \Exception("Failed to fetch Tennis Record profile. Status: {$response->status()}");
        }

        return self::parseProfileRating($response->body());
    }

    public static function parseProfileRating(string $html): ?array
    {
        $patterns = [
            // Rating in bold span (Tennis Record format) - most common
            '/<span[^>]*font-weight:\s*bold[^>]*>([3-5]\.\d+)\s+([SCMTA])<\/span>/i',
            '/Rating:\s*<[^>]+>([3-5]\.\d+)([SCMTA])<\/[^>]+>/i',
            '/USTA\s+Rating:\s*([3-5]\.\d+)([SCMTA])/i',
            '/<td[^>]*>Rating<\/td>\s*<td[^>]*>([3-5]\.\d+)([SCMTA])<\/td>/i',
            // Rating directly in any table cell (no label)
            '/<td[^>]*>\s*([3-5]\.\d+)\s*([SCMTA])\s*<\/td>/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $m)) {
                $rating = floatval($m[1]);
                $type = strtoupper($m[2]);

                if ($rating >= 3.0 && $rating <= 5.0) {
                    return ['rating' => $rating, 'type' => $type];
                }

                return null;
            }
        }

        return null;
    }

    private static function baseRequest(string $userAgent, int $timeout, int $connectTimeout): PendingRequest
    {
        return Http::withHeaders([
            'User-Agent' => $userAgent,
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
            'Accept-Language' => 'en-US,en;q=0.5',
        ])->withoutVerifying()->timeout($timeout)->connectTimeout($connectTimeout);
    }

    /**
     * Mirrors /javascript/browser-protection.js and returns the BrowserVerified cookie value.
     */
    private static function solveBrowserChallenge(string $userAgent): string
    {
        $base = 'https://www.tennisrecord.com/BrowserChallenge.ashx';

        $challenge = self::baseRequest($userAgent, 30, 10)->get("$base?action=challenge");
        $token = $challenge->json('token');

        if (!$challenge->successful() || !$token) {
            throw new \Exception('Tennis Record browser verification: could not obtain a challenge');
        }

        // The script requires 12 leading zero bits (hash[0] == 0 and the high nibble of hash[1] == 0).
        $counter = null;
        for ($i = 0; $i < 10_000_000; $i++) {
            $hash = hash('sha256', $token . ':' . $i, true);
            if ($hash[0] === "\0" && (ord($hash[1]) & 0xF0) === 0) {
                $counter = $i;
                break;
            }
        }

        if ($counter === null) {
            throw new \Exception('Tennis Record browser verification: challenge unsolved');
        }

        $verify = self::baseRequest($userAgent, 30, 10)
            ->asJson()
            ->post("$base?action=verify", ['token' => $token, 'counter' => $counter]);

        $cookie = $verify->cookies()->getCookieByName('BrowserVerified')?->getValue();

        if (!$verify->successful() || $verify->json('verified') !== true || !$cookie) {
            throw new \Exception('Tennis Record browser verification: server rejected the proof');
        }

        return $cookie;
    }

    /**
     * Tennis Record sometimes answers with a "Browser Verification" bot-check page
     * (HTTP 200) instead of the real page. Fail loudly rather than parse it as an
     * empty roster/schedule/match.
     */
    public static function isBlocked(string $html): bool
    {
        return str_contains($html, 'browser-protection.js') || str_contains($html, '<title>Browser Verification</title>');
    }

    public static function assertNotBlocked(string $html): void
    {
        if (self::isBlocked($html)) {
            throw new \Exception('Tennis Record returned a browser verification page instead of the requested page');
        }
    }

    /**
     * Scrape team data from Tennis Record page
     */
    public function scrapeTeamData($tennisRecordLink)
    {
        try {
            Log::info("Starting to scrape Tennis Record link: {$tennisRecordLink}");


            // Make request to Tennis Record page
            $response = self::fetch($tennisRecordLink, 120, 30);

            if (!$response->successful()) {
                throw new \Exception("Failed to fetch Tennis Record page. Status: {$response->status()}");
            }

            $html = $response->body();
            self::assertNotBlocked($html);

            // Parse the HTML to extract team data
            $teamData = $this->parseTeamDataFromHtml($html, $tennisRecordLink);

            return $teamData;
        } catch (\Exception $e) {
            Log::error("Tennis Record scraping failed: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Parse team data from HTML content
     */
    private function parseTeamDataFromHtml($html, $tennisRecordLink)
    {
        // Extract team name
        $teamName = $this->extractTeamName($html, $tennisRecordLink);

        // Extract players
        $players = $this->extractPlayers($html);

        Log::info("Scraped Tennis Record team data", [
            'team_name' => $teamName,
            'player_count' => count($players),
            'players' => $players
        ]);

        return [
            'team_name' => $teamName,
            'players' => $players,
            'tennis_record_link' => $tennisRecordLink
        ];
    }

    /**
     * Extract team name from HTML
     */
    private function extractTeamName($html, $tennisRecordLink)
    {
        // Look for the team name in the table
        // Pattern: <td>Team Name</td> after "Team Profile" header
        if (preg_match('/<td style="text-align:left;" class="padding10">([^<]+)<\/td>[^<]*<\/tr>[^<]*<\/table>\s*<\/div>/s', $html, $matches)) {
            return trim($matches[1]);
        }

        // Alternative: look for the last table row before the player table
        if (preg_match_all('/<tr style="height:60px;"[^>]*>.*?<td[^>]*>([^<]+)<\/td>/s', $html, $matches)) {
            $possibleNames = $matches[1];
            foreach (array_reverse($possibleNames) as $name) {
                $name = trim($name);
                // Skip league names and take the team name
                if (!str_contains($name, 'Adult') && !str_contains($name, 'League') && strlen($name) > 5) {
                    return $name;
                }
            }
        }

        // Fallback: generate from URL
        if (preg_match('/teamname=([^&]+)/', $tennisRecordLink, $matches)) {
            return urldecode($matches[1]);
        }

        return 'Tennis Record Team ' . date('Y-m-d H:i');
    }

    /**
     * Extract players from HTML using DomCrawler
     */
    private function extractPlayers($html)
    {
        $players = [];

        try {
            $crawler = new Crawler($html);

            // Find the main roster table (looking for table with player links)
            $tables = $crawler->filter('table');
            $tableCount = $tables->count();

            foreach ($tables as $table) {
                $tableCrawler = new Crawler($table);

                // Find header row to identify column positions
                $headerCells = $tableCrawler->filter('tr')->first()->filter('th, td');
                $nameColumnIndex = null;
                $ratingColumnIndex = null;

                $headerCells->each(function (Crawler $cell, $index) use (&$nameColumnIndex, &$ratingColumnIndex) {
                    $text = strtolower(trim($cell->text()));
                    if ($text === 'name') {
                        $nameColumnIndex = $index;
                    } elseif ($text === 'rating') {
                        $ratingColumnIndex = $index;
                    }
                });

                Log::info("Found column indexes", [
                    'name_column' => $nameColumnIndex,
                    'rating_column' => $ratingColumnIndex
                ]);

                // Process each row in the table
                $tableCrawler->filter('tr')->each(function (Crawler $row) use (&$players, $nameColumnIndex, $ratingColumnIndex) {
                    // Skip header rows
                    if ($row->filter('th')->count() > 0) {
                        return;
                    }

                    $cells = $row->filter('td');

                    // Skip if not enough cells
                    if ($cells->count() === 0) {
                        return;
                    }

                    // Extract player name from the name column
                    $fullName = null;
                    $rating = null;
                    $playerProfileLink = null;

                    if ($nameColumnIndex !== null && $cells->count() > $nameColumnIndex) {
                        $nameCell = $cells->eq($nameColumnIndex);
                        $playerLink = $nameCell->filter('a.link[href*="profile.aspx"]');

                        Log::info($playerLink->attr('href'));

                        if ($playerLink->count() > 0) {
                            $fullName = trim($playerLink->text());

                            // Extract the player's Tennis Record profile link
                            $href = $playerLink->attr('href');
                            if ($href) {
                                // Build full URL if needed
                                if (!str_starts_with($href, 'http')) {
                                    $playerProfileLink = 'https://www.tennisrecord.com' . (str_starts_with($href, '/') ? '' : '/') . $href;
                                } else {
                                    $playerProfileLink = $href;
                                }
                            }
                        }
                    }

                    Log::info($playerProfileLink);

                    // Extract rating from the rating column
                    if ($ratingColumnIndex !== null && $cells->count() > $ratingColumnIndex) {
                        $ratingCell = $cells->eq($ratingColumnIndex);
                        $ratingText = trim($ratingCell->text());

                        // Extract numeric rating (e.g., "3.5" from text)
                        if (preg_match('/\d+\.\d+/', $ratingText, $matches)) {
                            $rating = $matches[0];
                        }
                    }

                    // Skip if no valid name found
                    if (!$fullName || strlen($fullName) < 3 || is_numeric($fullName)) {
                        return;
                    }

                    // Parse the name
                    $nameParts = $this->parsePlayerName($fullName);

                    if ($nameParts) {
                        $playerData = $nameParts;
                        if ($rating) {
                            $playerData['USTA_dynamic_rating'] = $rating;
                        }
                        if ($playerProfileLink) {
                            $playerData['tennis_record_link'] = $playerProfileLink;
                        }

                        $players[] = $playerData;
                    }
                });

                // If we found players in this table, we're done
                if (count($players) > 0) {
                    break;
                }
            }

        } catch (\Exception $e) {
            Log::error("Error parsing players with DomCrawler: " . $e->getMessage());
            // Fall back to empty array
            return [];
        }

        // Remove duplicates
        $uniquePlayers = [];
        foreach ($players as $player) {
            $key = strtolower(trim($player['first_name'] . ' ' . $player['last_name']));
            if (!isset($uniquePlayers[$key])) {
                $uniquePlayers[$key] = $player;
            }
        }

        return array_values($uniquePlayers);
    }

    /**
     * Parse player name into first and last name
     */
    private function parsePlayerName($fullName)
    {
        $fullName = trim($fullName);

        // Handle "Last, First" format
        if (strpos($fullName, ',') !== false) {
            $parts = explode(',', $fullName, 2);
            return [
                'first_name' => $this->cleanName(trim($parts[1])),
                'last_name' => $this->cleanName(trim($parts[0]))
            ];
        }

        // Handle "First Last" or "First Middle Last" format
        $words = preg_split('/\s+/', $fullName);

        if (count($words) >= 2) {
            // Take last word as last name, everything else as first name
            $lastName = array_pop($words);
            $firstName = implode(' ', $words);

            return [
                'first_name' => $this->cleanName($firstName),
                'last_name' => $this->cleanName($lastName)
            ];
        }

        return null;
    }

    /**
     * Clean and format name
     */
    private function cleanName($name)
    {
        $name = trim($name);
        // Keep original capitalization from Tennis Record
        return $name;
    }

    /**
     * Scrape league data to get all team links
     */
    public function scrapeLeagueTeams($tennisRecordLeagueLink)
    {
        try {
            Log::info("Starting to scrape Tennis Record league link: {$tennisRecordLeagueLink}");


            // Make request to Tennis Record league page
            $response = self::fetch($tennisRecordLeagueLink, 120, 30);

            if (!$response->successful()) {
                throw new \Exception("Failed to fetch Tennis Record league page. Status: {$response->status()}");
            }

            $html = $response->body();
            self::assertNotBlocked($html);

            // Parse the HTML to extract team links
            $teams = $this->extractTeamLinksFromLeague($html);

            Log::info("Scraped Tennis Record league data", [
                'team_count' => count($teams),
                'teams' => $teams
            ]);

            return $teams;
        } catch (\Exception $e) {
            Log::error("Tennis Record league scraping failed: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Extract team links from league HTML
     */
    private function extractTeamLinksFromLeague($html)
    {
        $teams = [];

        try {
            $crawler = new Crawler($html);

            // Find all team profile links
            $teamLinks = $crawler->filter('a.link[href*="teamprofile.aspx"]');

            $teamLinks->each(function (Crawler $link) use (&$teams) {
                $teamName = trim($link->text());
                $href = $link->attr('href');

                // Build full URL if needed
                if (!str_starts_with($href, 'http')) {
                    $href = 'https://www.tennisrecord.com' . (str_starts_with($href, '/') ? '' : '/') . $href;
                }

                // Avoid duplicates
                $key = strtolower($teamName);
                if (!isset($teams[$key]) && $teamName && strlen($teamName) > 3) {
                    $teams[$key] = [
                        'name' => $teamName,
                        'link' => $href
                    ];
                }
            });

            Log::info("Extracted team links from league", [
                'count' => count($teams)
            ]);

        } catch (\Exception $e) {
            Log::error("Error extracting team links from league: " . $e->getMessage());
            throw $e;
        }

        return array_values($teams);
    }
}
