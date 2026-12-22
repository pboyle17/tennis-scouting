<?php

namespace App\Services;

use App\Exceptions\UstaSessionExpiredException;
use App\Models\Configuration;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Reads league match data from the TennisLink Stats & Standings pages.
 *
 * TennisLink needs a logged-in session: the cookie comes from USTA_SESSION_COOKIE. The flight
 * pages are ASP.NET UpdatePanels, so a flight is opened by posting its search token ("s=..." in
 * the page URL fragment) and each tab (Match Summary, Match Schedule) is another postback that
 * has to carry the __VIEWSTATE returned by the previous one. Individual scorecards are plain GETs.
 */
class UstaLeagueScrapingService
{
    private const BASE_URL = 'https://tennislink.usta.com/Leagues/Main/StatsAndStandings.aspx';
    private const USER_AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36';
    private const SCORECARD_REPORT_TYPE = 7;
    private const TAB_MATCH_SCHEDULE = 4;
    private const TAB_MATCH_SUMMARY = 5;
    private const TAB_ROSTER = 6;

    private array $state = [];

    /**
     * @param string|null $cookie Override for the session cookie; normally read from the Configurations page
     */
    public function __construct(private ?string $cookie = null)
    {
    }

    /**
     * The saved Configuration's cookie, falling back to USTA_SESSION_COOKIE in the environment.
     */
    private function sessionCookie(): ?string
    {
        return $this->cookie
            ?: (Configuration::first()?->usta_session_cookie ?: config('services.usta.session_cookie'));
    }

    /**
     * Resolve a search token (the "s=" value after the # of a TennisLink page URL) to the flight's
     * stable "Link to this Page" URL, which can be fetched with a plain GET and stored on a league.
     */
    public function shareLinkForToken(string $searchToken): string
    {
        $this->openSearchPage();
        $panel = $this->postBack('ctl00$ScriptManager1', 's=' . $searchToken, 'ctl00$ScriptManager1');

        if (!preg_match('/id="ctl00_mainContent_lnkShare"[^>]*href="([^"]+)"/', $panel, $m)) {
            throw new \RuntimeException('Could not find the flight link; the search token may have expired.');
        }

        return self::BASE_URL . '?' . html_entity_decode(explode('?', $m[1], 2)[1] ?? '');
    }

    /**
     * Fetch a flight's matches (Match Summary + Match Schedule tabs merged by match id).
     * Returns ['flight' => [...], 'matches' => [...]]; scorecards are fetched separately.
     */
    public function fetchFlight(string $flightLink): array
    {
        $summaryHtml = $this->fetchTab($flightLink, self::TAB_MATCH_SUMMARY);
        $schedule = $this->parseMatchSchedule($this->fetchTab($flightLink, self::TAB_MATCH_SCHEDULE));

        $matches = array_map(
            fn($match) => $match + ['location' => $schedule[$match['external_id']]['location'] ?? null],
            $this->parseMatchSummary($summaryHtml)
        );

        return ['flight' => $this->parseFlightHeader($summaryHtml), 'matches' => $matches];
    }

    /**
     * Fetch a flight's Player Roster tab: one entry per team with its captain, facility and players.
     */
    public function fetchRoster(string $flightLink): array
    {
        return $this->parseRoster($this->fetchTab($flightLink, self::TAB_ROSTER));
    }

    /**
     * Fetch one tab of a flight by its stable link. The link's par3 value picks the tab.
     */
    private function fetchTab(string $flightLink, int $tab): string
    {
        parse_str((string) parse_url($flightLink, PHP_URL_QUERY), $query);
        if (empty($query['par1']) || empty($query['par2'])) {
            throw new \InvalidArgumentException("Not a TennisLink flight link: {$flightLink}");
        }

        return $this->bodyOrFail($this->request()->get(self::BASE_URL, [
            't' => $query['t'] ?? 5,
            'par1' => $query['par1'],
            'par2' => $query['par2'],
            'par3' => $tab,
        ]));
    }

    /**
     * Fetch one match's scorecard: courts, players and set scores.
     */
    public function fetchScorecard(int $matchId): array
    {
        $response = $this->request()->get(self::BASE_URL, [
            't' => self::SCORECARD_REPORT_TYPE,
            'par1' => $matchId,
            'par2' => 0,
            'par3' => 0,
        ]);

        return $this->parseScorecard($this->bodyOrFail($response));
    }

    public function parseFlightHeader(string $html): array
    {
        $xpath = $this->xpath($html);
        $texts = [];
        foreach ($xpath->query('//td[contains(@class,"bottom")]') as $cell) {
            $texts[] = $this->clean($cell->textContent);
        }

        return [
            'section' => $texts[0] ?? null,
            'district' => $texts[1] ?? null,
            'league' => $texts[2] ?? null,
            'team_ntrp_gender' => $texts[3] ?? null,
            'name' => $texts[4] ?? null,
        ];
    }

    /**
     * Match Summary tab: one row per match with the court tally for each side.
     */
    public function parseMatchSummary(string $html): array
    {
        $xpath = $this->xpath($html);
        $matches = [];

        foreach ($xpath->query('//tr[td[contains(@class,"tdTss")]][.//div[contains(@class,"hastooltip")]]') as $row) {
            $cells = $xpath->query('./td', $row);
            if ($cells->length < 12) {
                continue;
            }

            $tooltip = $this->tooltipValues($xpath, $row);
            $matchId = (int) preg_replace('/\D/', '', $xpath->query('.//div[contains(@class,"hastooltip")]//a', $row)->item(0)?->textContent ?? '');
            if (!$matchId) {
                continue;
            }

            $matches[] = [
                'external_id' => $matchId,
                'date' => $this->clean($cells->item(1)->textContent),
                'time' => $this->clean($cells->item(2)->textContent),
                'home_team' => $tooltip['Team:'] ?? $this->clean($cells->item(3)->textContent),
                'away_team' => $tooltip['Opponent:'] ?? $this->clean($cells->item(5)->textContent),
                'home_score' => $this->intOrNull($cells->item(7)->textContent),
                'away_score' => $this->intOrNull($cells->item(8)->textContent),
                'home_match_points' => $this->intOrNull($cells->item(9)->textContent),
                'away_match_points' => $this->intOrNull($cells->item(10)->textContent),
                'status' => $this->statusText($xpath, $cells->item(11)),
            ];
        }

        return $matches;
    }

    /**
     * Match Schedule tab: keyed by match id, adds the facility.
     */
    public function parseMatchSchedule(string $html): array
    {
        $xpath = $this->xpath($html);
        $schedule = [];

        foreach ($xpath->query('//tr[.//div[contains(@class,"hastooltip")] or .//td[contains(@class,"top")]]') as $row) {
            $cells = $xpath->query('./td', $row);
            if ($cells->length < 8) {
                continue;
            }
            $matchId = (int) preg_replace('/\D/', '', $this->firstLine($cells->item(0)->textContent));
            if (!$matchId) {
                continue;
            }

            $schedule[$matchId] = [
                'home_captain' => $this->clean($cells->item(4)->textContent),
                'away_captain' => $this->clean($cells->item(6)->textContent),
                'location' => $this->clean($cells->item(7)->textContent) ?: null,
            ];
        }

        return $schedule;
    }

    /**
     * Player Roster tab: one entry per team with its captain, facility and players.
     */
    public function parseRoster(string $html): array
    {
        // The page repeats a block per team, each starting at its team-name link
        $chunks = preg_split('/(?=<a[^>]*id="[^"]*lnkTeamForPlayerRoster")/', $html);
        array_shift($chunks);

        $teams = [];
        foreach ($chunks as $chunk) {
            $xpath = $this->xpath($chunk);

            $team = $this->clean($xpath->query('//a[contains(@id,"lnkTeamForPlayerRoster")]')->item(0)?->textContent ?? '');
            if ($team === '') {
                continue;
            }

            $players = [];
            foreach ($xpath->query('//tbody[contains(@id,"tbodyPlayerList")]/tr') as $row) {
                $name = $this->clean($xpath->query('./td[1]', $row)->item(0)?->textContent ?? '');
                if ($name !== '' && strcasecmp($name, 'Player') !== 0) {
                    $players[] = $name;
                }
            }

            $teams[] = [
                'team' => $team,
                'captain' => $this->clean($xpath->query('//a[contains(@id,"lnkCaptainForPlayerRoster")]')->item(0)?->textContent ?? '') ?: null,
                'facility' => $this->clean($xpath->query('//tr[td[normalize-space(.)="Facility Name"]]/following-sibling::tr[1]/td[1]')->item(0)?->textContent ?? '') ?: null,
                'players' => $players,
            ];
        }

        return $teams;
    }

    /**
     * Scorecard page. TennisLink prints each court's set scores from the winning side's point of
     * view ("6-4 6-3" for a visiting win means the visitor won 6-4 6-3), so scores are flipped
     * onto home/away using the winner marker. A court with no marker keeps the printed order.
     */
    public function parseScorecard(string $html): array
    {
        $xpath = $this->xpath($html);
        $text = $this->clean($xpath->document->textContent ?? '');

        $courts = [];
        foreach ($xpath->query('//table[contains(@class,"Segmented")]//tr') as $row) {
            $cells = $xpath->query('./td', $row);
            if ($cells->length < 7 || !preg_match('/(\d+)#\s*(Singles|Doubles)/i', $cells->item(0)->textContent, $label)) {
                continue;
            }

            $homeWon = $xpath->query('.//img[contains(@id,"imgHomePlayer")]', $row)->length > 0;
            $awayWon = $xpath->query('.//img[contains(@id,"imgVisitorPlayer")]', $row)->length > 0;
            $winner = $homeWon ? 'home' : ($awayWon ? 'away' : null);

            $sets = [];
            foreach ($this->lines($cells->item(6)) as $i => $line) {
                if (!preg_match('/^(\d+)-(\d+)$/', $line, $score)) {
                    continue;
                }
                [$first, $second] = [(int) $score[1], (int) $score[2]];
                $flip = $winner === 'away';
                $sets[] = [
                    'set_number' => $i + 1,
                    'home_score' => $flip ? $second : $first,
                    'away_score' => $flip ? $first : $second,
                ];
            }

            $courts[] = [
                'court_type' => strtolower($label[2]),
                'court_number' => (int) $label[1],
                'start_time' => $this->lines($cells->item(0))[1] ?? null,
                'home_players' => $this->playerNames($xpath, $cells->item(1)),
                'away_players' => $this->playerNames($xpath, $cells->item(4)),
                'result_type' => $this->resultType($xpath, $cells->item(1)),
                'winner' => $winner,
                'sets' => $sets,
            ];
        }

        return [
            'home_team' => $this->clean($xpath->query('//a[contains(@id,"lnkHomeTeamForScoreCard")]')->item(0)?->textContent ?? '') ?: null,
            'away_team' => $this->clean($xpath->query('//a[contains(@id,"lnkVisitorTeamForScoreCard")]')->item(0)?->textContent ?? '') ?: null,
            'status' => preg_match('/Status:\s*(.*?)\s*Today\'s Date/i', $text, $m) ? trim($m[1]) : null,
            'date_played' => preg_match('/Date Match Played:\s*(\d+\/\d+\/\d+)/i', $text, $m) ? $m[1] : null,
            'entry_date' => preg_match('/Entry Date:\s*(\d+\/\d+\/\d+)/i', $text, $m) ? $m[1] : null,
            'game_win_pct' => [
                'home' => preg_match('/GAME WINNING %:.*?\(Home Team\)\s*([\d.]+)%/i', $text, $m) ? (float) $m[1] : null,
                'away' => preg_match('/GAME WINNING %:.*?\(Visiting Team\)\s*([\d.]+)%/i', $text, $m) ? (float) $m[1] : null,
            ],
            'courts' => $courts,
        ];
    }

    private function openSearchPage(): void
    {
        $html = $this->bodyOrFail($this->request()->get(self::BASE_URL, ['t' => 'R-3']));
        $this->state = [];
        $this->captureHiddenFields($html);
    }

    /**
     * Post an UpdatePanel postback and return the HTML of the main content panel.
     */
    private function postBack(string $target, string $argument = '', ?string $trigger = null): string
    {
        $panel = $trigger ? $trigger . '|' . $trigger : 'ctl00$mainContent$UpdatePanel1|' . $target;

        $response = $this->request()
            ->withHeaders([
                'X-MicrosoftAjax' => 'Delta=true',
                'X-Requested-With' => 'XMLHttpRequest',
                'Origin' => 'https://tennislink.usta.com',
                'Referer' => self::BASE_URL . '?t=R-3',
            ])
            ->asForm()
            ->post(self::BASE_URL . '?t=R-3', $this->state + [
                'ctl00$ScriptManager1' => $panel,
                '__EVENTTARGET' => $target,
                '__EVENTARGUMENT' => $argument,
                'hdnCSRFLogId' => '',
                'hdnCSRFSessionRefreshed' => 'false',
                'ctl00$SocialMediaPanel$isExistSocialMedia' => 'False',
                'ctl00$mainContent$hdnSearchType' => 'DefaultType',
                'ctl00$mainContent$hfScoreEntryPopupShowHide' => '',
                'ctl00$mainContent$hfHistoryPointParam' => '',
                '__ASYNCPOST' => 'true',
            ]);

        $delta = $this->parseDelta($this->bodyOrFail($response));
        foreach ($delta as [$type, $id, $content]) {
            if ($type === 'hiddenField' && in_array($id, ['__VIEWSTATE', '__VIEWSTATEGENERATOR'], true)) {
                $this->state[$id] = $content;
            }
        }

        foreach ($delta as [$type, $id, $content]) {
            if ($type === 'updatePanel' && $id === 'ctl00_mainContent_UpdatePanel1') {
                return $content;
            }
        }

        return '';
    }

    /**
     * Split an ASP.NET partial-postback body ("length|type|id|content|...") into [type, id, content].
     */
    public function parseDelta(string $body): array
    {
        $parts = [];
        $offset = 0;
        while ($offset < strlen($body) && preg_match('/\G(\d+)\|([^|]*)\|([^|]*)\|/', $body, $m, 0, $offset)) {
            $start = $offset + strlen($m[0]);
            $parts[] = [$m[2], $m[3], substr($body, $start, (int) $m[1])];
            $offset = $start + (int) $m[1] + 1;
        }

        return $parts;
    }

    private function captureHiddenFields(string $html): void
    {
        foreach (['__VIEWSTATE', '__VIEWSTATEGENERATOR', 'hdnCSRFToken'] as $name) {
            if (preg_match('/name="' . preg_quote($name, '/') . '"[^>]*value="([^"]*)"/', $html, $m)) {
                $this->state[$name] = html_entity_decode($m[1]);
            }
        }
    }

    private function request(): PendingRequest
    {
        $cookie = $this->sessionCookie();
        if (!$cookie) {
            throw new UstaSessionExpiredException('No TennisLink session cookie is saved. Add one on the Configurations page.');
        }

        return Http::withHeaders(['Cookie' => $cookie, 'User-Agent' => self::USER_AGENT])
            ->timeout(60)
            ->withoutRedirecting();
    }

    /**
     * A redirect means the login page: the session cookie has expired.
     */
    private function bodyOrFail(Response $response): string
    {
        if ($response->redirect()) {
            throw new UstaSessionExpiredException();
        }
        if (!$response->successful()) {
            throw new \RuntimeException("TennisLink request failed with status {$response->status()}");
        }

        return $response->body();
    }

    private function xpath(string $html): \DOMXPath
    {
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new \DOMXPath($dom);
    }

    private function tooltipValues(\DOMXPath $xpath, \DOMNode $row): array
    {
        $values = [];
        foreach ($xpath->query('.//div[contains(@class,"tooltiptext")]//tr', $row) as $tr) {
            $tds = $xpath->query('./td', $tr);
            if ($tds->length >= 2) {
                $values[$this->clean($tds->item(0)->textContent)] = $this->clean($tds->item(1)->textContent);
            }
        }

        return $values;
    }

    /** Status cell holds a hidden and a visible copy of the text; use the visible one. */
    private function statusText(\DOMXPath $xpath, \DOMNode $cell): ?string
    {
        $visible = $xpath->query('.//span[contains(@style,"display:block")]', $cell)->item(0);

        return $this->clean(($visible ?? $cell)->textContent) ?: null;
    }

    private function playerNames(\DOMXPath $xpath, \DOMNode $cell): array
    {
        $names = [];
        foreach ($xpath->query('.//a', $cell) as $link) {
            $name = $this->clean($link->textContent);
            if ($name !== '') {
                $names[] = $name;
            }
        }

        return $names;
    }

    /** The plain text under the player links, e.g. "Completed", "Timed Match", "Default". */
    private function resultType(\DOMXPath $xpath, \DOMNode $cell): ?string
    {
        $text = '';
        foreach ($xpath->query('./text()', $cell) as $node) {
            $text .= ' ' . $node->textContent;
        }

        return $this->clean($text) ?: null;
    }

    /** Text lines of a cell, split on <br>. */
    private function lines(\DOMNode $cell): array
    {
        $html = '';
        foreach ($cell->childNodes as $child) {
            $html .= $cell->ownerDocument->saveHTML($child);
        }

        return array_values(array_filter(array_map(
            fn($line) => $this->clean(strip_tags($line)),
            preg_split('/<br\s*\/?>/i', $html)
        ), fn($line) => $line !== ''));
    }

    private function firstLine(string $text): string
    {
        foreach (preg_split('/\R/', $text) as $line) {
            if (trim($line) !== '') {
                return trim($line);
            }
        }

        return '';
    }

    private function clean(string $text): string
    {
        return trim(preg_replace('/\s+/', ' ', str_replace("\xC2\xA0", ' ', html_entity_decode($text))));
    }

    private function intOrNull(?string $text): ?int
    {
        $text = $this->clean($text ?? '');

        return preg_match('/^\d+$/', $text) ? (int) $text : null;
    }
}
