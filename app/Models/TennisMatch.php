<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TennisMatch extends Model
{
    protected $fillable = [
        'league_id',
        'home_team_id',
        'away_team_id',
        'location',
        'start_time',
        'home_score',
        'away_score',
        'external_id',
        'usta_match_id',
        'tennis_record_match_link'
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'home_score' => 'integer',
        'away_score' => 'integer',
    ];

    /**
     * Players ruled out of this match's projected lineups
     */
    public function unavailablePlayers()
    {
        return $this->belongsToMany(Player::class, 'match_unavailable_players')->withTimestamps();
    }

    /**
     * Get the league that the match belongs to
     */
    public function league()
    {
        return $this->belongsTo(League::class);
    }

    /**
     * Get the home team
     */
    public function homeTeam()
    {
        return $this->belongsTo(Team::class, 'home_team_id');
    }

    /**
     * Get the away team
     */
    public function awayTeam()
    {
        return $this->belongsTo(Team::class, 'away_team_id');
    }

    /**
     * Get the courts for this match
     */
    public function courts()
    {
        return $this->hasMany(Court::class);
    }

    /**
     * Determine the winning side ('home' or 'away'), or null if unplayed or still tied.
     * Ties on courts won are broken by total sets won, then total games won
     * (match tiebreaks are stored as a 1-0 set, so they count as one game).
     */
    public function winningSide(): ?string
    {
        if ($this->home_score === null || $this->away_score === null) return null;
        if ($this->home_score === 0 && $this->away_score === 0) return null;

        if ($this->home_score !== $this->away_score) {
            return $this->home_score > $this->away_score ? 'home' : 'away';
        }

        $tiebreak = $this->tiebreakTotals();
        if ($tiebreak['home_sets'] !== $tiebreak['away_sets']) {
            return $tiebreak['home_sets'] > $tiebreak['away_sets'] ? 'home' : 'away';
        }
        if ($tiebreak['home_games'] !== $tiebreak['away_games']) {
            return $tiebreak['home_games'] > $tiebreak['away_games'] ? 'home' : 'away';
        }

        return null;
    }

    /**
     * How a tied court score was decided: 'sets', 'games', or null if not decided by tiebreak.
     */
    public function tiebreakMethod(): ?string
    {
        if ($this->home_score === null || $this->home_score !== $this->away_score || $this->home_score === 0) {
            return null;
        }

        $tiebreak = $this->tiebreakTotals();
        if ($tiebreak['home_sets'] !== $tiebreak['away_sets']) return 'sets';
        if ($tiebreak['home_games'] !== $tiebreak['away_games']) return 'games';

        return null;
    }

    /**
     * Total sets (from court scores) and games (from court sets) for each side.
     */
    public function tiebreakTotals(): array
    {
        $totals = ['home_sets' => 0, 'away_sets' => 0, 'home_games' => 0, 'away_games' => 0];

        foreach ($this->courts as $court) {
            $totals['home_sets'] += (int) $court->home_score;
            $totals['away_sets'] += (int) $court->away_score;
            foreach ($court->courtSets as $set) {
                $totals['home_games'] += (int) $set->home_score;
                $totals['away_games'] += (int) $set->away_score;
            }
        }

        return $totals;
    }

    public function homeWon(): bool
    {
        return $this->winningSide() === 'home';
    }

    public function awayWon(): bool
    {
        return $this->winningSide() === 'away';
    }

    /** Matches run about three hours, so that's the length used for calendar events */
    public const CALENDAR_DURATION_HOURS = 3;

    public function calendarTitle(): string
    {
        return ($this->homeTeam?->name ?? 'Home') . ' vs ' . ($this->awayTeam?->name ?? 'Away');
    }

    /** Google Calendar "create event" link, or null when the match has no start time */
    public function googleCalendarUrl(): ?string
    {
        if (!$this->start_time) {
            return null;
        }
        $start = $this->start_time->copy()->utc();
        $end = $start->copy()->addHours(self::CALENDAR_DURATION_HOURS);

        return 'https://calendar.google.com/calendar/render?' . http_build_query([
            'action' => 'TEMPLATE',
            'text' => $this->calendarTitle(),
            'dates' => $start->format('Ymd\THis\Z') . '/' . $end->format('Ymd\THis\Z'),
            'location' => (string) $this->location,
            'details' => $this->league?->name ? 'League: ' . $this->league->name : '',
        ]);
    }

    /** iCalendar (.ics) body for this match, or null when it has no start time */
    public function toIcs(): ?string
    {
        if (!$this->start_time) {
            return null;
        }
        $start = $this->start_time->copy()->utc();
        $end = $start->copy()->addHours(self::CALENDAR_DURATION_HOURS);
        $escape = fn($v) => str_replace(["\\", ';', ',', "\r\n", "\n"], ["\\\\", '\\;', '\\,', '\\n', '\\n'], (string) $v);

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Tennis Scouting//Match//EN',
            'CALSCALE:GREGORIAN',
            'BEGIN:VEVENT',
            'UID:match-' . $this->id . '@tennis-scouting',
            'DTSTAMP:' . now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:' . $start->format('Ymd\THis\Z'),
            'DTEND:' . $end->format('Ymd\THis\Z'),
            'SUMMARY:' . $escape($this->calendarTitle()),
        ];
        if ($this->location) {
            $lines[] = 'LOCATION:' . $escape($this->location);
        }
        if ($this->league?->name) {
            $lines[] = 'DESCRIPTION:' . $escape('League: ' . $this->league->name);
        }
        $lines[] = 'END:VEVENT';
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines) . "\r\n";
    }
}
