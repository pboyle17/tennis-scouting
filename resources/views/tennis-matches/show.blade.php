@extends('layouts.app')

@section('title', 'Match Details')

@section('content')
<div class="scroll-smooth">
    <div class="container mx-auto px-4 py-6 md:p-6">
        <div class="max-w-4xl mx-auto">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center mb-6 gap-3">
            <h1 class="text-3xl font-bold text-gray-800">Match Details</h1>
            <div class="flex flex-wrap gap-2">
                @env('local')
                    @if($match->tennis_record_match_link || ($match->league?->usesUsta() && $match->usta_match_id))
                        <form method="POST" action="{{ route('tennis-matches.syncFromTennisRecord', $match->id) }}" style="display:inline;">
                            @csrf
                            <button type="submit" class="bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-4 rounded" title="Sync match details from {{ $match->league?->usesUsta() && $match->usta_match_id ? 'USTA' : 'Tennis Record' }}">
                                🎾 Sync from {{ $match->league?->usesUsta() && $match->usta_match_id ? 'USTA' : 'Tennis Record' }}
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('tennis-matches.edit', $match->id) }}" class="bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 px-4 rounded">
                        ✏️ Edit Match
                    </a>
                @endenv
                @if($match->start_time)
                    <a href="{{ route('tennis-matches.calendar', $match->id) }}" class="bg-indigo-500 hover:bg-indigo-600 text-white font-semibold py-2 px-4 rounded" title="Download an .ics file for Apple Calendar, Outlook, etc.">
                        📅 Add to Calendar
                    </a>
                    <a href="{{ $match->googleCalendarUrl() }}" target="_blank" rel="noopener" class="bg-indigo-500 hover:bg-indigo-600 text-white font-semibold py-2 px-4 rounded">
                        Google Calendar
                    </a>
                @endif
                @if($match->league)
                    <a href="{{ route('leagues.show', $match->league->id) }}" class="bg-gray-500 hover:bg-gray-600 text-white font-semibold py-2 px-4 rounded">
                        ← Back to League
                    </a>
                @else
                    <a href="{{ route('teams.show', $match->homeTeam->id) }}" class="bg-gray-500 hover:bg-gray-600 text-white font-semibold py-2 px-4 rounded">
                        ← Back to Team
                    </a>
                @endif
            </div>
        </div>


        @if(session('success'))
            <div class="bg-green-100 text-green-700 p-2 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif
        </div>
    </div>

    <!-- Section Navigation Tabs -->
    <div class="sticky top-14 z-40 bg-gray-100 shadow-sm mb-6" style="position: -webkit-sticky; position: sticky;">
        <div class="container mx-auto px-4 md:px-6">
            <div class="flex justify-center border-b border-gray-200">
                <nav class="flex space-x-8">
                    <a href="#results" class="py-3 px-1 border-b-2 border-transparent hover:border-blue-500 text-gray-600 hover:text-blue-600 font-medium transition">
                        Results
                    </a>
                    <a href="#insights" class="py-3 px-1 border-b-2 border-transparent hover:border-blue-500 text-gray-600 hover:text-blue-600 font-medium transition">
                        Insights
                    </a>
                    <a href="#players" class="py-3 px-1 border-b-2 border-transparent hover:border-blue-500 text-gray-600 hover:text-blue-600 font-medium transition">
                        Players
                    </a>
                </nav>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var sections = ['results', 'insights', 'players'];
            var tabLinks = {};
            sections.forEach(function (id) {
                tabLinks[id] = document.querySelector('nav a[href="#' + id + '"]');
            });

            var activeClasses = ['border-blue-500', 'text-blue-600'];
            var inactiveClasses = ['border-transparent', 'text-gray-600'];

            function setActiveTab(id) {
                sections.forEach(function (s) {
                    var el = tabLinks[s];
                    if (!el) return;
                    if (s === id) {
                        el.classList.remove(...inactiveClasses);
                        el.classList.add(...activeClasses);
                    } else {
                        el.classList.remove(...activeClasses);
                        el.classList.add(...inactiveClasses);
                    }
                });
            }

            sections.forEach(function (id) {
                if (tabLinks[id]) tabLinks[id].addEventListener('click', function () { setActiveTab(id); });
            });

            var stickyTabBar = document.querySelector('.sticky.top-14');
            function updateActiveTab() {
                if ((window.innerHeight + window.scrollY) >= document.body.scrollHeight - 10) {
                    setActiveTab(sections[sections.length - 1]);
                    return;
                }
                var offset = stickyTabBar ? stickyTabBar.getBoundingClientRect().bottom + 4 : 110;
                var active = null;
                for (var i = sections.length - 1; i >= 0; i--) {
                    var anchor = document.getElementById(sections[i]);
                    if (anchor && anchor.getBoundingClientRect().top <= offset) {
                        active = sections[i];
                        break;
                    }
                }
                if (active) setActiveTab(active);
                else sections.forEach(function (s) {
                    var el = tabLinks[s];
                    if (el) { el.classList.remove(...activeClasses); el.classList.add(...inactiveClasses); }
                });
            }
            window.addEventListener('scroll', updateActiveTab, { passive: true });
            updateActiveTab();

            function updateScrollPadding() {
                if (stickyTabBar) {
                    document.documentElement.style.scrollPaddingTop = (stickyTabBar.getBoundingClientRect().bottom + 8) + 'px';
                }
            }
            updateScrollPadding();
            window.addEventListener('resize', updateScrollPadding, { passive: true });
        });
    </script>

    <div class="container mx-auto px-4 md:p-6">
        <div class="max-w-4xl mx-auto">

        <!-- Match Information Card -->
        <div class="bg-white rounded-lg shadow-lg overflow-hidden mb-6">
            <!-- League Info -->
            @if($match->league)
                <div class="bg-gray-50 border-b border-gray-200 px-6 py-3">
                    <div class="text-sm text-gray-600">
                        League: <a href="{{ route('leagues.show', $match->league->id) }}" class="text-blue-600 hover:underline font-semibold">{{ $match->league->name }}</a>
                    </div>
                </div>
            @endif

            <!-- Match Score Display -->
            <div class="p-4 md:p-8">
                <div class="flex items-center justify-between mb-6">
                    <!-- Home Team -->
                    <div class="flex-1 text-center">
                        <a href="{{ route('teams.show', $match->homeTeam->id) }}" class="text-blue-600 hover:underline">
                            <h2 class="text-lg md:text-2xl font-bold text-gray-800 mb-1">{{ $match->homeTeam->name }}</h2>
                        </a>
                        <div class="text-xs md:text-sm text-gray-600">Home</div>
                    </div>

                    <!-- Score -->
                    <div class="px-2 md:px-8">
                        @if($match->home_score !== null && $match->away_score !== null)
                            <div class="flex items-center space-x-2 md:space-x-4">
                                <div class="text-4xl md:text-5xl font-bold {{ $match->homeWon() ? 'text-green-600' : 'text-gray-700' }}">
                                    {{ $match->home_score }}
                                </div>
                                <div class="text-2xl md:text-3xl text-gray-400">-</div>
                                <div class="text-4xl md:text-5xl font-bold {{ $match->awayWon() ? 'text-green-600' : 'text-gray-700' }}">
                                    {{ $match->away_score }}
                                </div>
                            </div>
                            @if($method = $match->tiebreakMethod())
                                @php $totals = $match->tiebreakTotals(); @endphp
                                <div class="text-xs text-gray-500 text-center mt-1">
                                    Won on {{ $method }}
                                    ({{ $totals["home_{$method}"] }}-{{ $totals["away_{$method}"] }})
                                </div>
                            @endif
                        @else
                            <div class="text-2xl text-gray-400 italic">Not played</div>
                        @endif
                    </div>

                    <!-- Away Team -->
                    <div class="flex-1 text-center">
                        <a href="{{ route('teams.show', $match->awayTeam->id) }}" class="text-blue-600 hover:underline">
                            <h2 class="text-lg md:text-2xl font-bold text-gray-800 mb-1">{{ $match->awayTeam->name }}</h2>
                        </a>
                        <div class="text-xs md:text-sm text-gray-600">Away</div>
                    </div>
                </div>

                <!-- Match Details -->
                <div class="border-t border-gray-200 pt-6 mt-6">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <div class="text-sm text-gray-600 mb-1">Date & Time</div>
                            <div class="text-lg font-semibold text-gray-800">
                                @if($match->start_time)
                                    {{ $match->start_time->format('l, F j, Y') }}
                                    <div class="text-sm text-gray-600 font-normal">{{ $match->start_time->format('g:i A') }}</div>
                                @else
                                    <span class="text-gray-400 italic">TBD</span>
                                @endif
                            </div>
                        </div>
                        <div>
                            <div class="text-sm text-gray-600 mb-1">Location</div>
                            <div class="text-lg font-semibold text-gray-800">
                                {{ $match->location ?? 'TBD' }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tennis Record Link -->
                @if($match->tennis_record_match_link)
                    <div class="border-t border-gray-200 pt-6 mt-6">
                        <a href="{{ $match->tennis_record_match_link }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-4 rounded">
                            🎾 View on Tennis Record
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <!-- Courts Table -->
        <div id="results"></div>
        @if($match->courts->count() > 0)
            <!-- Mobile Card View -->
            <div class="md:hidden space-y-4 mb-6">
                <h2 class="text-lg font-semibold text-gray-800 px-2">Court Results</h2>
                @foreach($match->courts->sortBy(function($court) {
                    return ($court->court_type === 'singles' ? '1' : '2') . str_pad($court->court_number, 3, '0', STR_PAD_LEFT);
                }) as $court)
                    @php
                        $homePlayers = $court->courtPlayers->where('team_id', $match->home_team_id);
                        $awayPlayers = $court->courtPlayers->where('team_id', $match->away_team_id);
                    @endphp
                    <div class="bg-white rounded-lg shadow p-4">
                        <div class="font-semibold text-gray-800 mb-3">{{ ucfirst($court->court_type) }} #{{ $court->court_number }}</div>

                        <div class="flex justify-between items-start">
                            <!-- Home Players -->
                            <div class="flex-1 pr-2">
                                <div class="text-xs text-gray-500 font-medium mb-1">Home</div>
                                @if($homePlayers->isEmpty() && $court->is_default)
                                    <span class="text-xs text-orange-500 italic">Defaulted</span>
                                @else
                                    @foreach($homePlayers as $cp)
                                        @php
                                            $utrRating = $court->court_type === 'singles' ? $cp->utr_singles_rating : $cp->utr_doubles_rating;
                                        @endphp
                                        <div class="text-sm {{ $cp->won ? 'text-green-600 font-semibold' : 'text-gray-700' }}">
                                            <a href="{{ route('players.show', $cp->player->id) }}" class="hover:underline">
                                                {{ $cp->player->first_name }} {{ $cp->player->last_name }}
                                            </a>
                                            @if($utrRating)
                                                <span class="text-xs text-gray-400">({{ number_format($utrRating, 2) }})</span>
                                            @endif
                                        </div>
                                    @endforeach
                                    @php $pairUtrs = $court->court_type === 'doubles' ? $homePlayers->pluck('utr_doubles_rating')->filter() : collect(); @endphp
                                    @if($homePlayers->count() === 2 && $pairUtrs->count() === 2)
                                        <div class="text-xs text-gray-500 mt-1">Avg: <span class="font-semibold text-gray-700">{{ number_format($pairUtrs->avg(), 2) }}</span></div>
                                    @endif
                                @endif
                            </div>

                            <!-- Score -->
                            <div class="text-center px-3">
                                @if($court->courtSets->count() > 0)
                                    @foreach($court->courtSets->sortBy('set_number') as $set)
                                        <div class="text-sm font-semibold">
                                            <span class="{{ $set->home_score > $set->away_score ? 'text-green-600' : 'text-gray-900' }}">{{ $set->home_score }}</span>-<span class="{{ $set->away_score > $set->home_score ? 'text-green-600' : 'text-gray-900' }}">{{ $set->away_score }}</span>
                                        </div>
                                    @endforeach
                                @else
                                    <span class="text-gray-400 text-sm">-</span>
                                @endif
                            </div>

                            <!-- Away Players -->
                            <div class="flex-1 pl-2 text-right">
                                <div class="text-xs text-gray-500 font-medium mb-1">Away</div>
                                @if($awayPlayers->isEmpty() && $court->is_default)
                                    <span class="text-xs text-orange-500 italic">Defaulted</span>
                                @else
                                    @foreach($awayPlayers as $cp)
                                        @php
                                            $utrRating = $court->court_type === 'singles' ? $cp->utr_singles_rating : $cp->utr_doubles_rating;
                                        @endphp
                                        <div class="text-sm {{ $cp->won ? 'text-green-600 font-semibold' : 'text-gray-700' }}">
                                            @if($utrRating)
                                                <span class="text-xs text-gray-400">({{ number_format($utrRating, 2) }})</span>
                                            @endif
                                            <a href="{{ route('players.show', $cp->player->id) }}" class="hover:underline">
                                                {{ $cp->player->first_name }} {{ $cp->player->last_name }}
                                            </a>
                                        </div>
                                    @endforeach
                                    @php $pairUtrs = $court->court_type === 'doubles' ? $awayPlayers->pluck('utr_doubles_rating')->filter() : collect(); @endphp
                                    @if($awayPlayers->count() === 2 && $pairUtrs->count() === 2)
                                        <div class="text-xs text-gray-500 mt-1">Avg: <span class="font-semibold text-gray-700">{{ number_format($pairUtrs->avg(), 2) }}</span></div>
                                    @endif
                                @endif
                            </div>
                        </div>

                        @env('local')
                            <div class="mt-3 pt-3 border-t border-gray-200">
                                <form method="POST" action="{{ route('courts.destroy', $court->id) }}" class="inline" onsubmit="return confirm('Are you sure you want to delete this court?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-900 text-sm">Delete</button>
                                </form>
                            </div>
                        @endenv
                    </div>
                @endforeach
            </div>

            <!-- Desktop Table View -->
            <div class="hidden md:block bg-white rounded-lg shadow-lg overflow-hidden mb-6">
                <div class="bg-gray-50 border-b border-gray-200 px-6 py-3">
                    <h2 class="text-lg font-semibold text-gray-800">Court Results</h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Court</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Home Players</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Score</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Away Players</th>
                                @env('local')
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                @endenv
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($match->courts->sortBy(function($court) {
                                // Singles (1) come before doubles (2), then sort by court number
                                return ($court->court_type === 'singles' ? '1' : '2') . str_pad($court->court_number, 3, '0', STR_PAD_LEFT);
                            }) as $court)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        {{ ucfirst($court->court_type) }} #{{ $court->court_number }}
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        @php
                                            $homePlayers = $court->courtPlayers->where('team_id', $match->home_team_id);
                                        @endphp
                                        @if($homePlayers->isEmpty() && $court->is_default)
                                            <span class="text-xs text-orange-500 italic">Defaulted</span>
                                        @else
                                            @foreach($homePlayers as $cp)
                                                @php
                                                    $utrRating = $court->court_type === 'singles' ? $cp->utr_singles_rating : $cp->utr_doubles_rating;
                                                @endphp
                                                <div class="{{ $cp->won ? 'text-green-600 font-semibold' : 'text-gray-700' }}">
                                                    <a href="{{ route('players.show', $cp->player->id) }}" class="hover:underline">
                                                        {{ $cp->player->first_name }} {{ $cp->player->last_name }}
                                                    </a>
                                                    @if($utrRating)
                                                        <span class="text-xs text-gray-400 font-normal">({{ number_format($utrRating, 2) }})</span>
                                                    @endif
                                                </div>
                                            @endforeach
                                            @php $pairUtrs = $court->court_type === 'doubles' ? $homePlayers->pluck('utr_doubles_rating')->filter() : collect(); @endphp
                                            @if($homePlayers->count() === 2 && $pairUtrs->count() === 2)
                                                <div class="text-xs text-gray-500 mt-1">Avg: <span class="font-semibold text-gray-700">{{ number_format($pairUtrs->avg(), 2) }}</span></div>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        @if($court->courtSets->count() > 0)
                                            <div class="text-sm font-semibold">
                                                @foreach($court->courtSets->sortBy('set_number') as $set)
                                                    <div>
                                                        <span class="{{ $set->home_score > $set->away_score ? 'text-green-600' : 'text-gray-900' }}">{{ $set->home_score }}</span>
                                                        <span class="text-gray-900">-</span>
                                                        <span class="{{ $set->away_score > $set->home_score ? 'text-green-600' : 'text-gray-900' }}">{{ $set->away_score }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-gray-400 italic">-</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        @php
                                            $awayPlayers = $court->courtPlayers->where('team_id', $match->away_team_id);
                                        @endphp
                                        @if($awayPlayers->isEmpty() && $court->is_default)
                                            <span class="text-xs text-orange-500 italic">Defaulted</span>
                                        @else
                                            @foreach($awayPlayers as $cp)
                                                @php
                                                    $utrRating = $court->court_type === 'singles' ? $cp->utr_singles_rating : $cp->utr_doubles_rating;
                                                @endphp
                                                <div class="{{ $cp->won ? 'text-green-600 font-semibold' : 'text-gray-700' }}">
                                                    <a href="{{ route('players.show', $cp->player->id) }}" class="hover:underline">
                                                        {{ $cp->player->first_name }} {{ $cp->player->last_name }}
                                                    </a>
                                                    @if($utrRating)
                                                        <span class="text-xs text-gray-400 font-normal">({{ number_format($utrRating, 2) }})</span>
                                                    @endif
                                                </div>
                                            @endforeach
                                            @php $pairUtrs = $court->court_type === 'doubles' ? $awayPlayers->pluck('utr_doubles_rating')->filter() : collect(); @endphp
                                            @if($awayPlayers->count() === 2 && $pairUtrs->count() === 2)
                                                <div class="text-xs text-gray-500 mt-1">Avg: <span class="font-semibold text-gray-700">{{ number_format($pairUtrs->avg(), 2) }}</span></div>
                                            @endif
                                        @endif
                                    </td>
                                    @env('local')
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <form method="POST" action="{{ route('courts.destroy', $court->id) }}" class="inline" onsubmit="return confirm('Are you sure you want to delete this court?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-900 ml-3">Delete</button>
                                            </form>
                                        </td>
                                    @endenv
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="bg-gray-50 border border-gray-200 rounded-lg p-6 text-center text-gray-500">
                <p class="text-sm">
                    No court results available.
                    @env('local')
                        Click "Sync from Tennis Record" to import court results.
                    @endenv
                </p>
            </div>
        @endif

        <!-- Match Preview -->
        <div id="insights"></div>
        @include('tennis-matches.partials.lineup-predictions', ['lineupTeams' => [
            ['name' => $match->homeTeam->name, 'team' => $match->homeTeam, 'lineups' => $lineupPredictions['home'], 'availability' => ['match' => $match, 'unavailable_ids' => $unavailablePlayerIds]],
            ['name' => $match->awayTeam->name, 'team' => $match->awayTeam, 'lineups' => $lineupPredictions['away'], 'availability' => ['match' => $match, 'unavailable_ids' => $unavailablePlayerIds]],
        ]])
        @if((!empty($homeCourtStats) || !empty($awayCourtStats)))
            <div class="bg-white rounded-lg shadow-lg overflow-hidden mb-6">
                <div class="bg-gray-50 border-b border-gray-200 px-6 py-3">
                    <h2 class="text-lg font-semibold text-gray-800">Match Preview - Court Position Averages</h2>
                    <p class="text-sm text-gray-500 mt-1">Click on any row to see player/team details</p>
                </div>

                <div class="p-4 md:p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Home Team Stats -->
                        <div>
                            <h3 class="text-md font-semibold text-gray-800 mb-3">{{ $match->homeTeam->name }}</h3>
                            @if(!empty($homeCourtStats))
                                <table class="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Court</th>
                                            <th class="px-3 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Avg UTR</th>
                                            <th class="px-3 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Avg USTA</th>
                                            <th class="px-3 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Win %</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php $previewTeamId = $match->home_team_id; @endphp
                                        @foreach($homeCourtStats as $index => $stat)
                                            <tr class="hover:bg-gray-50 cursor-pointer border-t border-gray-200 home-court-row" data-court-index="{{ $index }}">
                                                <td class="px-3 py-2 text-sm text-gray-700">
                                                    <span class="inline-block w-3 transition-transform duration-200">▶</span>
                                                    {{ ucfirst($stat['court_type']) }} #{{ $stat['court_number'] }}
                                                </td>
                                                <td class="px-3 py-2 text-sm text-center text-gray-700">
                                                    @if($stat['court_type'] === 'singles' && $stat['avg_utr_singles'])
                                                        {{ number_format($stat['avg_utr_singles'], 2) }}
                                                    @elseif($stat['court_type'] === 'doubles' && $stat['avg_utr_doubles'])
                                                        {{ number_format($stat['avg_utr_doubles'], 2) }}
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td class="px-3 py-2 text-sm text-center text-gray-700">
                                                    @if($stat['avg_usta_dynamic'])
                                                        {{ number_format($stat['avg_usta_dynamic'], 2) }}
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td class="px-3 py-2 text-sm text-center">
                                                    @if($stat['court_win_percentage'] !== null)
                                                        <span class="font-semibold {{ $stat['court_win_percentage'] >= 50 ? 'text-green-600' : 'text-red-600' }}">
                                                            {{ number_format($stat['court_win_percentage'], 1) }}%
                                                        </span>
                                                    @else
                                                        <span class="text-gray-400">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr class="home-court-details hidden" data-court-index="{{ $index }}">
                                                <td colspan="4" class="px-3 py-2 bg-gray-50">
                                                    @if(!empty($stat['players']))
                                                        <div class="ml-6 text-xs">
                                                            <table class="min-w-full">
                                                                <thead class="bg-gray-100">
                                                                    <tr>
                                                                        <th class="px-2 py-1 text-left text-xs font-semibold text-gray-600">Player/Team</th>
                                                                        <th class="px-2 py-1 text-center text-xs font-semibold text-gray-600">Record</th>
                                                                        <th class="px-2 py-1 text-center text-xs font-semibold text-gray-600">Win%</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach($stat['players'] as $player)
                                                                        <tr class="hover:bg-gray-100">
                                                                            <td class="px-2 py-1 text-gray-700">
                                                                                <div class="relative group cursor-pointer inline-block">
                                                                                    @if($player['is_team'])
                                                                                        @php
                                                                                            $names = explode(' / ', $player['player_name']);
                                                                                            $ids = $player['player_ids'];
                                                                                            $currentUtrs = $player['current_utrs'] ?? [];
                                                                                        @endphp
                                                                                        @foreach($names as $idx => $name)
                                                                                            @if($idx > 0) / @endif
                                                                                            <a href="{{ route('players.show', $ids[$idx]) }}" class="text-blue-600 hover:underline">{{ $name }}</a>@if(!empty($currentUtrs[$idx]))<span class="text-gray-400 font-normal ml-0.5">({{ number_format($currentUtrs[$idx], 2) }})</span>@else<span class="text-gray-400 font-normal ml-0.5">( - )</span>@endif
                                                                                        @endforeach
                                                                                    @else
                                                                                        <a href="{{ route('players.show', $player['player_id']) }}" class="text-blue-600 hover:underline">{{ $player['player_name'] }}</a>@if(!empty($player['current_utr']))<span class="text-gray-400 font-normal ml-0.5">({{ number_format($player['current_utr'], 2) }})</span>@else<span class="text-gray-400 font-normal ml-0.5">( - )</span>@endif
                                                                                    @endif
                                                                                </div>
                                                                            </td>
                                                                            <td class="px-2 py-1 text-center text-gray-700">
                                                                                @if($player['is_team'])
                                                                                    <a href="{{ route('players.show', $player['player_ids'][0]) }}?court={{ $stat['court_type'] }}&line={{ $stat['court_number'] }}&team={{ $previewTeamId }}&partner={{ $player['player_ids'][1] ?? '' }}#match-history" class="hover:underline"><span class="text-green-600 font-semibold">{{ $player['wins'] }}</span>-<span class="text-red-600 font-semibold">{{ $player['losses'] }}</span></a>
                                                                                @else
                                                                                    <a href="{{ route('players.show', $player['player_id']) }}?court={{ $stat['court_type'] }}&line={{ $stat['court_number'] }}&team={{ $previewTeamId }}#match-history" class="hover:underline"><span class="text-green-600 font-semibold">{{ $player['wins'] }}</span>-<span class="text-red-600 font-semibold">{{ $player['losses'] }}</span></a>
                                                                                @endif
                                                                            </td>
                                                                            <td class="px-2 py-1 text-center">
                                                                                @if($player['total'] > 0)
                                                                                    <span class="font-semibold {{ $player['win_percentage'] >= 50 ? 'text-green-600' : 'text-red-600' }}">
                                                                                        {{ number_format($player['win_percentage'], 1) }}%
                                                                                    </span>
                                                                                @else
                                                                                    -
                                                                                @endif
                                                                            </td>
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <p class="text-gray-500 text-sm">No court statistics available</p>
                            @endif
                        </div>

                        <!-- Away Team Stats -->
                        <div>
                            <h3 class="text-md font-semibold text-gray-800 mb-3">{{ $match->awayTeam->name }}</h3>
                            @if(!empty($awayCourtStats))
                                <table class="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Court</th>
                                            <th class="px-3 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Avg UTR</th>
                                            <th class="px-3 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Avg USTA</th>
                                            <th class="px-3 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Win %</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php $previewTeamId = $match->away_team_id; @endphp
                                        @foreach($awayCourtStats as $index => $stat)
                                            <tr class="hover:bg-gray-50 cursor-pointer border-t border-gray-200 away-court-row" data-court-index="{{ $index }}">
                                                <td class="px-3 py-2 text-sm text-gray-700">
                                                    <span class="inline-block w-3 transition-transform duration-200">▶</span>
                                                    {{ ucfirst($stat['court_type']) }} #{{ $stat['court_number'] }}
                                                </td>
                                                <td class="px-3 py-2 text-sm text-center text-gray-700">
                                                    @if($stat['court_type'] === 'singles' && $stat['avg_utr_singles'])
                                                        {{ number_format($stat['avg_utr_singles'], 2) }}
                                                    @elseif($stat['court_type'] === 'doubles' && $stat['avg_utr_doubles'])
                                                        {{ number_format($stat['avg_utr_doubles'], 2) }}
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td class="px-3 py-2 text-sm text-center text-gray-700">
                                                    @if($stat['avg_usta_dynamic'])
                                                        {{ number_format($stat['avg_usta_dynamic'], 2) }}
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td class="px-3 py-2 text-sm text-center">
                                                    @if($stat['court_win_percentage'] !== null)
                                                        <span class="font-semibold {{ $stat['court_win_percentage'] >= 50 ? 'text-green-600' : 'text-red-600' }}">
                                                            {{ number_format($stat['court_win_percentage'], 1) }}%
                                                        </span>
                                                    @else
                                                        <span class="text-gray-400">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr class="away-court-details hidden" data-court-index="{{ $index }}">
                                                <td colspan="4" class="px-3 py-2 bg-gray-50">
                                                    @if(!empty($stat['players']))
                                                        <div class="ml-6 text-xs">
                                                            <table class="min-w-full">
                                                                <thead class="bg-gray-100">
                                                                    <tr>
                                                                        <th class="px-2 py-1 text-left text-xs font-semibold text-gray-600">Player/Team</th>
                                                                        <th class="px-2 py-1 text-center text-xs font-semibold text-gray-600">Record</th>
                                                                        <th class="px-2 py-1 text-center text-xs font-semibold text-gray-600">Win%</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach($stat['players'] as $player)
                                                                        <tr class="hover:bg-gray-100">
                                                                            <td class="px-2 py-1 text-gray-700">
                                                                                <div class="relative group cursor-pointer inline-block">
                                                                                    @if($player['is_team'])
                                                                                        @php
                                                                                            $names = explode(' / ', $player['player_name']);
                                                                                            $ids = $player['player_ids'];
                                                                                            $currentUtrs = $player['current_utrs'] ?? [];
                                                                                        @endphp
                                                                                        @foreach($names as $idx => $name)
                                                                                            @if($idx > 0) / @endif
                                                                                            <a href="{{ route('players.show', $ids[$idx]) }}" class="text-blue-600 hover:underline">{{ $name }}</a>@if(!empty($currentUtrs[$idx]))<span class="text-gray-400 font-normal ml-0.5">({{ number_format($currentUtrs[$idx], 2) }})</span>@else<span class="text-gray-400 font-normal ml-0.5">( - )</span>@endif
                                                                                        @endforeach
                                                                                    @else
                                                                                        <a href="{{ route('players.show', $player['player_id']) }}" class="text-blue-600 hover:underline">{{ $player['player_name'] }}</a>@if(!empty($player['current_utr']))<span class="text-gray-400 font-normal ml-0.5">({{ number_format($player['current_utr'], 2) }})</span>@else<span class="text-gray-400 font-normal ml-0.5">( - )</span>@endif
                                                                                    @endif
                                                                                </div>
                                                                            </td>
                                                                            <td class="px-2 py-1 text-center text-gray-700">
                                                                                @if($player['is_team'])
                                                                                    <a href="{{ route('players.show', $player['player_ids'][0]) }}?court={{ $stat['court_type'] }}&line={{ $stat['court_number'] }}&team={{ $previewTeamId }}&partner={{ $player['player_ids'][1] ?? '' }}#match-history" class="hover:underline"><span class="text-green-600 font-semibold">{{ $player['wins'] }}</span>-<span class="text-red-600 font-semibold">{{ $player['losses'] }}</span></a>
                                                                                @else
                                                                                    <a href="{{ route('players.show', $player['player_id']) }}?court={{ $stat['court_type'] }}&line={{ $stat['court_number'] }}&team={{ $previewTeamId }}#match-history" class="hover:underline"><span class="text-green-600 font-semibold">{{ $player['wins'] }}</span>-<span class="text-red-600 font-semibold">{{ $player['losses'] }}</span></a>
                                                                                @endif
                                                                            </td>
                                                                            <td class="px-2 py-1 text-center">
                                                                                @if($player['total'] > 0)
                                                                                    <span class="font-semibold {{ $player['win_percentage'] >= 50 ? 'text-green-600' : 'text-red-600' }}">
                                                                                        {{ number_format($player['win_percentage'], 1) }}%
                                                                                    </span>
                                                                                @else
                                                                                    -
                                                                                @endif
                                                                            </td>
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <p class="text-gray-500 text-sm">No court statistics available</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Singles Lineup Comparison -->
        @if($matchLineupData && count($matchLineupData) > 0)
            <div class="hidden md:block bg-white rounded-lg shadow-lg overflow-hidden mb-6">
                <div class="bg-gray-50 border-b border-gray-200 px-6 py-3 flex justify-between items-center">
                    <h2 class="text-lg font-semibold text-gray-800">Singles Lineup Comparison</h2>
                    <div class="flex items-center space-x-4">
                        <label class="flex items-center space-x-2 text-sm cursor-pointer">
                            <input type="checkbox" id="matchVerifiedOnlyFilter" class="rounded text-blue-600 focus:ring-blue-500">
                            <span class="font-semibold text-green-600">✓ Verified UTR Only</span>
                        </label>
                        <div class="flex space-x-2">
                            <button id="toggleMatchUTR" class="px-4 py-2 bg-blue-500 text-white rounded text-sm font-semibold">
                                UTR
                            </button>
                            <button id="toggleMatchUSTA" class="px-4 py-2 bg-gray-300 text-gray-700 rounded text-sm font-semibold">
                                USTA
                            </button>
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <div id="matchLineupChart" class="mt-4 overflow-x-auto">
                        <!-- Chart will be rendered here -->
                    </div>
                </div>
            </div>
        @endif

        <!-- Doubles Lineup Comparison -->
        @if($matchDoublesLineupData && count($matchDoublesLineupData) > 0)
            <div class="hidden md:block bg-white rounded-lg shadow-lg overflow-hidden mb-6">
                <div class="bg-gray-50 border-b border-gray-200 px-6 py-4">
                    <div class="flex justify-between items-center">
                        <h2 class="text-lg font-semibold text-gray-800">Doubles Lineup Comparison (Top 8)</h2>
                        <div class="flex items-center space-x-4">
                            <label class="flex items-center space-x-2 text-sm cursor-pointer">
                                <input type="checkbox" id="matchDoublesVerifiedOnlyFilter" class="rounded text-blue-600 focus:ring-blue-500">
                                <span class="font-semibold text-green-600">✓ Verified UTR Only</span>
                            </label>
                            <div class="flex space-x-2">
                                <button id="toggleMatchDoublesUTR" class="px-4 py-2 bg-blue-500 text-white rounded text-sm font-semibold">
                                    UTR
                                </button>
                                <button id="toggleMatchDoublesUSTA" class="px-4 py-2 bg-gray-300 text-gray-700 rounded text-sm font-semibold">
                                    USTA
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <div id="matchDoublesLineupChart" class="mt-4 overflow-x-auto">
                        <!-- Chart will be rendered here -->
                    </div>
                </div>
            </div>
        @endif

        <!-- Players Table -->
        <div id="players"></div>
        @if($players->count() > 0)
            <!-- Mobile Sort Controls -->
            <div class="md:hidden mb-4 space-y-3 px-2">
                <h2 class="text-lg font-semibold text-gray-800">Match Players</h2>
                <div class="flex items-center gap-2 text-sm">
                    <span class="text-gray-600 font-medium">Sort:</span>
                    <select id="mobileSortField" class="flex-1 border rounded px-2 py-2 text-sm">
                        <option value="first_name" {{ $sortField === 'first_name' ? 'selected' : '' }}>Name</option>
                        <option value="utr_singles_rating" {{ $sortField === 'utr_singles_rating' ? 'selected' : '' }}>UTR Singles</option>
                        <option value="utr_doubles_rating" {{ $sortField === 'utr_doubles_rating' ? 'selected' : '' }}>UTR Doubles</option>
                        <option value="USTA_dynamic_rating" {{ $sortField === 'USTA_dynamic_rating' ? 'selected' : '' }}>USTA Rating</option>
                    </select>
                    <button id="mobileSortDirection" class="border rounded px-3 py-2 text-sm bg-gray-100" data-direction="{{ $sortDirection }}">
                        {{ $sortDirection === 'asc' ? '↑' : '↓' }}
                    </button>
                </div>
            </div>

            <!-- Mobile Card View -->
            <div class="md:hidden space-y-4 px-2 mb-6">
                @php
                    $rank = 1;
                @endphp
                @foreach($players as $player)
                    @php
                        $isHomeTeam = $player->team_id === $match->home_team_id;
                        $teamColor = $isHomeTeam ? 'text-blue-600' : 'text-red-600';
                        $teamBg = $isHomeTeam ? 'bg-blue-50 border-blue-200' : 'bg-red-50 border-red-200';
                        $isPromoted = $match->league && $match->league->NTRP_rating && $player->USTA_rating && $player->USTA_rating > $match->league->NTRP_rating;
                        $isPlayingUp = $match->league && $match->league->NTRP_rating && $player->USTA_rating && $player->USTA_rating < $match->league->NTRP_rating;

                        // Singles record
                        $singlesWins = 0;
                        $singlesLosses = 0;
                        foreach ($player->courtPlayers as $courtPlayer) {
                            if ($courtPlayer->court->court_type === 'singles') {
                                $court = $courtPlayer->court;
                                if ($match->league && $court->tennisMatch->league_id !== $match->league->id) continue;
                                $isHome = $court->tennisMatch->home_team_id === $player->team_id;
                                if ($isHome && $court->home_score > $court->away_score) $singlesWins++;
                                elseif ($isHome && $court->home_score < $court->away_score) $singlesLosses++;
                                elseif (!$isHome && $court->away_score > $court->home_score) $singlesWins++;
                                elseif (!$isHome && $court->away_score < $court->home_score) $singlesLosses++;
                            }
                        }

                        // Doubles record
                        $doublesWins = 0;
                        $doublesLosses = 0;
                        foreach ($player->courtPlayers as $courtPlayer) {
                            if ($courtPlayer->court->court_type === 'doubles') {
                                $court = $courtPlayer->court;
                                if ($match->league && $court->tennisMatch->league_id !== $match->league->id) continue;
                                $isHome = $court->tennisMatch->home_team_id === $player->team_id;
                                if ($isHome && $court->home_score > $court->away_score) $doublesWins++;
                                elseif ($isHome && $court->home_score < $court->away_score) $doublesLosses++;
                                elseif (!$isHome && $court->away_score > $court->home_score) $doublesWins++;
                                elseif (!$isHome && $court->away_score < $court->home_score) $doublesLosses++;
                            }
                        }
                    @endphp
                    <div class="bg-white rounded-lg shadow p-4 border-l-4 {{ $isHomeTeam ? 'border-blue-500' : 'border-red-500' }}">
                        <div class="flex justify-between items-start mb-3">
                            <div class="flex-1">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="text-sm font-semibold text-gray-500">#{{ $rank++ }}</span>
                                    <a href="{{ route('players.show', $player->id) }}" class="{{ $teamColor }} font-semibold hover:underline">
                                        {{ $player->first_name }} {{ $player->last_name }}
                                    </a>
                                    @if($match->league && !$match->league->is_combo)
                                        @if($isPromoted)
                                            <span class="text-yellow-500" title="Promoted to {{ number_format($player->USTA_rating, 1) }}">🏅</span>
                                        @endif
                                        @if($isPlayingUp)
                                            <span title="Playing up from {{ number_format($player->USTA_rating, 1) }}">⚔️</span>
                                        @endif
                                    @endif
                                </div>
                                <a href="{{ route('teams.show', $player->team_id) }}" class="{{ $teamColor }} text-sm hover:underline">
                                    {{ $player->team_name }}
                                </a>
                                <span class="text-xs text-gray-500 ml-2">{{ $isHomeTeam ? 'Home' : 'Away' }}</span>
                            </div>
                            @if($player->utr_id || $player->tennis_record_link)
                                <button onclick="openPlayerLinksModal({{ $player->id }}, '{{ $player->first_name }} {{ $player->last_name }}', '{{ $player->utr_id }}', '{{ $player->tennis_record_link }}')" class="bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold px-4 py-2 rounded">
                                    🔗 Links
                                </button>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <span class="font-semibold text-gray-600">UTR Singles:</span>
                                <span class="text-gray-700 ml-1">
                                    @if($player->utr_singles_rating)
                                        {{ number_format($player->utr_singles_rating, 2) }}
                                        @if($player->utr_singles_reliable)
                                            <span class="text-green-600 font-bold">✓</span>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </span>
                            </div>
                            <div>
                                <span class="font-semibold text-gray-600">UTR Doubles:</span>
                                <span class="text-gray-700 ml-1">
                                    @if($player->utr_doubles_rating)
                                        {{ number_format($player->utr_doubles_rating, 2) }}
                                        @if($player->utr_doubles_reliable)
                                            <span class="text-green-600 font-bold">✓</span>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </span>
                            </div>
                            <div>
                                <span class="font-semibold text-gray-600">USTA:</span>
                                <span class="text-gray-700 ml-1">{{ $player->USTA_dynamic_rating ?? '-' }}</span>
                            </div>
                            <div>
                                <span class="font-semibold text-gray-600">S Record:</span>
                                <span class="text-gray-700 ml-1">
                                    @if($singlesWins > 0 || $singlesLosses > 0)
                                        <a href="{{ route('players.show', $player->id) }}?court=singles&team={{ $player->team_id }}#match-history" class="hover:underline text-blue-600"><span class="text-green-600 font-semibold">{{ $singlesWins }}</span>-<span class="text-red-600 font-semibold">{{ $singlesLosses }}</span></a>
                                    @else
                                        -
                                    @endif
                                </span>
                            </div>
                            <div>
                                <span class="font-semibold text-gray-600">D Record:</span>
                                <span class="text-gray-700 ml-1">
                                    @if($doublesWins > 0 || $doublesLosses > 0)
                                        <a href="{{ route('players.show', $player->id) }}?court=doubles&team={{ $player->team_id }}#match-history" class="hover:underline text-blue-600"><span class="text-green-600 font-semibold">{{ $doublesWins }}</span>-<span class="text-red-600 font-semibold">{{ $doublesLosses }}</span></a>
                                    @else
                                        -
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Desktop Table View -->
            <div class="hidden md:block bg-white rounded-lg shadow-lg overflow-hidden mb-6">
                <div class="bg-gray-50 border-b border-gray-200 px-6 py-3">
                    <h2 class="text-lg font-semibold text-gray-800">Match Players</h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Rank</th>
                                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Player</th>
                                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Team</th>
                                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">
                                    <div class="flex items-center gap-2">
                                        <span id="filterSinglesReliable" class="cursor-pointer text-lg font-bold {{ request('singles_verified') ? 'text-green-600' : 'text-gray-400' }}" title="Filter verified ratings">✓</span>
                                        <a href="{{ route('tennis-matches.show', array_merge(['match' => $match->id, 'sort' => 'utr_singles_rating', 'direction' => ($sortField == 'utr_singles_rating' && $sortDirection == 'desc') ? 'asc' : 'desc'], request()->only(['singles_verified', 'doubles_verified']))) . '#players' }}" class="hover:text-blue-600">
                                            UTR Singles
                                            @if($sortField == 'utr_singles_rating')
                                                <span class="ml-1">{{ $sortDirection == 'asc' ? '↑' : '↓' }}</span>
                                            @endif
                                        </a>
                                    </div>
                                </th>
                                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">
                                    <div class="flex items-center gap-2">
                                        <span id="filterDoublesReliable" class="cursor-pointer text-lg font-bold {{ request('doubles_verified') ? 'text-green-600' : 'text-gray-400' }}" title="Filter verified ratings">✓</span>
                                        <a href="{{ route('tennis-matches.show', array_merge(['match' => $match->id, 'sort' => 'utr_doubles_rating', 'direction' => ($sortField == 'utr_doubles_rating' && $sortDirection == 'desc') ? 'asc' : 'desc'], request()->only(['singles_verified', 'doubles_verified']))) . '#players' }}" class="hover:text-blue-600">
                                            UTR Doubles
                                            @if($sortField == 'utr_doubles_rating')
                                                <span class="ml-1">{{ $sortDirection == 'asc' ? '↑' : '↓' }}</span>
                                            @endif
                                        </a>
                                    </div>
                                </th>
                                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">
                                    <a href="{{ route('tennis-matches.show', array_merge(['match' => $match->id, 'sort' => 'USTA_dynamic_rating', 'direction' => ($sortField == 'USTA_dynamic_rating' && $sortDirection == 'desc') ? 'asc' : 'desc'], request()->only(['singles_verified', 'doubles_verified']))) . '#players' }}" class="hover:text-blue-600">
                                        USTA Dynamic
                                        @if($sortField == 'USTA_dynamic_rating')
                                            <span class="ml-1">{{ $sortDirection == 'asc' ? '↑' : '↓' }}</span>
                                        @endif
                                    </a>
                                </th>
                                <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Singles Record</th>
                                <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Doubles Record</th>
                                <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Player Links</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @php
                                $rank = 1;
                            @endphp
                            @foreach($players as $player)
                                @php
                                    $isPromoted = $match->league && $match->league->NTRP_rating && $player->USTA_rating && $player->USTA_rating > $match->league->NTRP_rating;
                                    $isPlayingUp = $match->league && $match->league->NTRP_rating && $player->USTA_rating && $player->USTA_rating < $match->league->NTRP_rating;
                                @endphp
                                <tr class="hover:bg-gray-50 match-player-row" data-singles-reliable="{{ $player->utr_singles_reliable ? '1' : '0' }}" data-doubles-reliable="{{ $player->utr_doubles_reliable ? '1' : '0' }}">
                                    <td class="px-4 py-2 text-sm text-gray-700 font-semibold match-player-rank">{{ $rank++ }}</td>
                                    <td class="px-4 py-2 text-sm">
                                        @php
                                            $isHomeTeam = $player->team_id === $match->home_team_id;
                                            $teamColor = $isHomeTeam ? 'text-blue-600' : 'text-red-600';
                                        @endphp
                                        <a href="{{ route('players.show', $player->id) }}" class="{{ $teamColor }} hover:underline font-semibold">
                                            {{ $player->first_name }} {{ $player->last_name }}
                                        </a>
                                        @if(!$match->league->is_combo)
                                            @if($isPromoted)
                                                <span class="relative inline-block group">
                                                    <span class="text-yellow-500">🏅</span>
                                                    <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2
                                                                opacity-0 group-hover:opacity-100 transition pointer-events-none
                                                                bg-gray-800 text-white text-xs rounded py-1 px-2
                                                                whitespace-nowrap z-50">
                                                        Promoted to {{ number_format($player->USTA_rating, 1) }}
                                                    </div>
                                                </span>
                                            @endif
                                            @if($isPlayingUp)
                                                <span class="relative inline-block group">
                                                    <span>⚔️</span>
                                                    <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2
                                                                opacity-0 group-hover:opacity-100 transition pointer-events-none
                                                                bg-gray-800 text-white text-xs rounded py-1 px-2
                                                                whitespace-nowrap z-50">
                                                        Playing up from {{ number_format($player->USTA_rating, 1) }}
                                                    </div>
                                                </span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-sm">
                                        <a href="{{ route('teams.show', $player->team_id) }}" class="{{ $teamColor }} hover:underline">
                                            {{ $player->team_name }}
                                        </a>
                                    </td>
                                    <td class="px-4 py-2 text-sm text-gray-700">
                                        @if($player->utr_singles_rating)
                                            <div class="relative inline-block group">
                                                <span>{{ number_format($player->utr_singles_rating, 2) }}</span>
                                                @if($player->utr_singles_reliable)
                                                    <span class="text-green-600 font-bold" title="100% Reliable">✓</span>
                                                @endif
                                                @if($player->utr_singles_updated_at)
                                                    <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2
                                                                opacity-0 group-hover:opacity-100 transition pointer-events-none
                                                                bg-gray-800 text-white text-xs rounded py-1 px-2
                                                                whitespace-nowrap z-50">
                                                        Last updated: {{ \Carbon\Carbon::parse($player->utr_singles_updated_at)->format('M d, Y h:i A') }}
                                                    </div>
                                                @endif
                                            </div>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-sm text-gray-700">
                                        @if($player->utr_doubles_rating)
                                            <div class="relative inline-block group">
                                                <span>{{ number_format($player->utr_doubles_rating, 2) }}</span>
                                                @if($player->utr_doubles_reliable)
                                                    <span class="text-green-600 font-bold" title="100% Reliable">✓</span>
                                                @endif
                                                @if($player->utr_doubles_updated_at)
                                                    <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2
                                                                opacity-0 group-hover:opacity-100 transition pointer-events-none
                                                                bg-gray-800 text-white text-xs rounded py-1 px-2
                                                                whitespace-nowrap z-50">
                                                        Last updated: {{ \Carbon\Carbon::parse($player->utr_doubles_updated_at)->format('M d, Y h:i A') }}
                                                    </div>
                                                @endif
                                            </div>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-sm text-gray-700">
                                        @if($player->USTA_dynamic_rating)
                                            <div class="relative inline-block group">
                                                <span>{{ $player->USTA_dynamic_rating }}</span>
                                                @if($player->tennis_record_last_sync)
                                                    <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2
                                                                opacity-0 group-hover:opacity-100 transition pointer-events-none
                                                                bg-gray-800 text-white text-xs rounded py-1 px-2
                                                                whitespace-nowrap z-50">
                                                        Last synced: {{ \Carbon\Carbon::parse($player->tennis_record_last_sync)->format('M d, Y h:i A') }}
                                                    </div>
                                                @endif
                                            </div>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-sm text-center text-gray-700">
                                        @php
                                            // Calculate singles record (wins-losses) for this league only
                                            $singlesWins = 0;
                                            $singlesLosses = 0;

                                            foreach ($player->courtPlayers as $courtPlayer) {
                                                if ($courtPlayer->court->court_type === 'singles') {
                                                    $court = $courtPlayer->court;

                                                    // Only count matches in this match's league
                                                    if ($match->league && $court->tennisMatch->league_id !== $match->league->id) {
                                                        continue;
                                                    }

                                                    $isHomeTeam = $court->tennisMatch->home_team_id === $player->team_id;

                                                    if ($isHomeTeam && $court->home_score > $court->away_score) {
                                                        $singlesWins++;
                                                    } elseif ($isHomeTeam && $court->home_score < $court->away_score) {
                                                        $singlesLosses++;
                                                    } elseif (!$isHomeTeam && $court->away_score > $court->home_score) {
                                                        $singlesWins++;
                                                    } elseif (!$isHomeTeam && $court->away_score < $court->home_score) {
                                                        $singlesLosses++;
                                                    }
                                                }
                                            }
                                        @endphp
                                        @if($singlesWins > 0 || $singlesLosses > 0)
                                            <a href="{{ route('players.show', $player->id) }}?court=singles&team={{ $player->team_id }}#match-history" class="font-semibold hover:underline text-blue-600"><span class="text-green-600">{{ $singlesWins }}</span>-<span class="text-red-600">{{ $singlesLosses }}</span></a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-sm text-center text-gray-700">
                                        @php
                                            // Calculate doubles record (wins-losses) for this league only
                                            $doublesWins = 0;
                                            $doublesLosses = 0;

                                            foreach ($player->courtPlayers as $courtPlayer) {
                                                if ($courtPlayer->court->court_type === 'doubles') {
                                                    $court = $courtPlayer->court;

                                                    // Only count matches in this match's league
                                                    if ($match->league && $court->tennisMatch->league_id !== $match->league->id) {
                                                        continue;
                                                    }

                                                    $isHomeTeam = $court->tennisMatch->home_team_id === $player->team_id;

                                                    if ($isHomeTeam && $court->home_score > $court->away_score) {
                                                        $doublesWins++;
                                                    } elseif ($isHomeTeam && $court->home_score < $court->away_score) {
                                                        $doublesLosses++;
                                                    } elseif (!$isHomeTeam && $court->away_score > $court->home_score) {
                                                        $doublesWins++;
                                                    } elseif (!$isHomeTeam && $court->away_score < $court->home_score) {
                                                        $doublesLosses++;
                                                    }
                                                }
                                            }
                                        @endphp
                                        @if($doublesWins > 0 || $doublesLosses > 0)
                                            <a href="{{ route('players.show', $player->id) }}?court=doubles&team={{ $player->team_id }}#match-history" class="font-semibold hover:underline text-blue-600"><span class="text-green-600">{{ $doublesWins }}</span>-<span class="text-red-600">{{ $doublesLosses }}</span></a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-sm text-center">
                                        <div class="flex items-center justify-center space-x-2">
                                            @if($player->utr_id)
                                                <div class="relative inline-block group">
                                                    <a href="https://app.utrsports.net/profiles/{{ $player->utr_id }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center">
                                                        <img src="{{ asset('images/utr_logo.avif') }}" alt="UTR Profile" class="h-5 w-5">
                                                    </a>
                                                    @if($player->utr_singles_updated_at)
                                                        <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2
                                                                    opacity-0 group-hover:opacity-100 transition pointer-events-none
                                                                    bg-gray-800 text-white text-xs rounded py-1 px-2
                                                                    whitespace-nowrap z-50">
                                                            Updated: {{ \Carbon\Carbon::parse($player->utr_singles_updated_at)->format('M d, Y h:i A') }}
                                                        </div>
                                                    @endif
                                                </div>
                                            @endif
                                            @if($player->tennis_record_link)
                                                <div class="relative inline-block group">
                                                    <a href="{{ $player->tennis_record_link }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center text-green-600 hover:text-green-800">
                                                        <span class="text-xl leading-none">🎾</span>
                                                    </a>
                                                    @if($player->tennis_record_last_sync)
                                                        <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2
                                                                    opacity-0 group-hover:opacity-100 transition pointer-events-none
                                                                    bg-gray-800 text-white text-xs rounded py-1 px-2
                                                                    whitespace-nowrap z-50">
                                                            Last synced: {{ \Carbon\Carbon::parse($player->tennis_record_last_sync)->format('M d, Y h:i A') }}
                                                        </div>
                                                    @endif
                                                </div>
                                            @endif
                                            @if(!$player->utr_id && !$player->tennis_record_link)
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Home Team Court Position Expand/Collapse
        const homeCourtRows = document.querySelectorAll('.home-court-row');
        homeCourtRows.forEach(row => {
            row.addEventListener('click', function() {
                const courtIndex = this.dataset.courtIndex;
                const detailsRow = document.querySelector(`.home-court-details[data-court-index="${courtIndex}"]`);
                const arrow = this.querySelector('span');

                if (detailsRow) {
                    detailsRow.classList.toggle('hidden');

                    // Rotate arrow
                    if (detailsRow.classList.contains('hidden')) {
                        arrow.style.transform = 'rotate(0deg)';
                    } else {
                        arrow.style.transform = 'rotate(90deg)';
                    }
                }
            });
        });

        // Away Team Court Position Expand/Collapse
        const awayCourtRows = document.querySelectorAll('.away-court-row');
        awayCourtRows.forEach(row => {
            row.addEventListener('click', function() {
                const courtIndex = this.dataset.courtIndex;
                const detailsRow = document.querySelector(`.away-court-details[data-court-index="${courtIndex}"]`);
                const arrow = this.querySelector('span');

                if (detailsRow) {
                    detailsRow.classList.toggle('hidden');

                    // Rotate arrow
                    if (detailsRow.classList.contains('hidden')) {
                        arrow.style.transform = 'rotate(0deg)';
                    } else {
                        arrow.style.transform = 'rotate(90deg)';
                    }
                }
            });
        });

    // Team court-position averages (e.g. each team's #1 singles average), drawn as dashed lines on the lineup charts
    const matchCourtAverages = {
        [@json($match->home_team_id)]: @json($homeCourtStats ?? []),
        [@json($match->away_team_id)]: @json($awayCourtStats ?? []),
    };
    const courtAvgDashes = { 1: '8,4', 2: '3,3', 3: '10,3,2,3' };

    // Returns [{teamIndex, number, value}] for the given court type and rating type
    function getCourtAverageLines(teamData, courtType, ratingType) {
        const lines = [];
        teamData.forEach((team, teamIndex) => {
            (matchCourtAverages[team.team_id] || [])
                .filter(stat => stat.court_type === courtType)
                .forEach(stat => {
                    const raw = ratingType === 'utr'
                        ? (courtType === 'singles' ? stat.avg_utr_singles : stat.avg_utr_doubles)
                        : stat.avg_usta_dynamic;
                    const value = raw != null ? parseFloat(raw) : null;
                    if (value) lines.push({ teamIndex, number: stat.court_number, value });
                });
        });
        return lines;
    }

    // SVG for the average lines, with labels in the right margin nudged apart so they don't overlap
    function renderCourtAverageLines(lines, courtType, yScale, margin, width, colors) {
        let out = '';
        const prefix = courtType === 'singles' ? 'S' : 'D';
        const labels = lines.map(line => ({ ...line, y: yScale(line.value) })).sort((a, b) => a.y - b.y);
        let lastY = -Infinity;
        labels.forEach(line => {
            const color = colors[line.teamIndex % colors.length];
            out += `<line x1="${margin.left}" y1="${line.y}" x2="${width - margin.right}" y2="${line.y}" stroke="${color}" stroke-width="1.5" stroke-dasharray="${courtAvgDashes[line.number] || '6,3'}" opacity="0.7"><title>${prefix}${line.number} average: ${line.value.toFixed(2)}</title></line>`;
            const labelY = Math.max(line.y + 4, lastY + 13);
            lastY = labelY;
            out += `<text x="${width - margin.right + 6}" y="${labelY}" font-size="11" font-weight="600" fill="${color}">${prefix}${line.number} avg ${line.value.toFixed(2)}</text>`;
        });
        return out;
    }

    // Match Lineup Comparison Chart
    @if($matchLineupData && count($matchLineupData) > 0)
        const matchLineupData = @json($matchLineupData);
        let currentMatchRatingType = 'utr';
        let matchVerifiedOnlyEnabled = false;

        function renderMatchLineupChart() {
            const chartContainer = document.getElementById('matchLineupChart');
            if (!chartContainer) return;

            const positions = [1, 2, 3, 4, 5, 6];
            let minRating = Infinity;
            let maxRating = -Infinity;

            // Sort and position players based on selected rating type
            const sortedTeamData = matchLineupData.map(team => {
                // Sort players by selected rating (highest first)
                const sortedPlayers = [...team.players]
                    .filter(player => {
                        const rating = currentMatchRatingType === 'utr' ? player.utr_singles : player.usta_dynamic;
                        if (rating == null) return false;

                        // If verified filter is enabled and viewing UTR, only show verified players
                        if (matchVerifiedOnlyEnabled && currentMatchRatingType === 'utr') {
                            return player.utr_singles_reliable === true;
                        }

                        return true;
                    })
                    .sort((a, b) => {
                        const ratingA = currentMatchRatingType === 'utr' ? a.utr_singles : a.usta_dynamic;
                        const ratingB = currentMatchRatingType === 'utr' ? b.utr_singles : b.usta_dynamic;
                        return ratingB - ratingA; // Descending order
                    })
                    .slice(0, 6) // Top 6 only
                    .map((player, index) => ({
                        ...player,
                        position: index + 1
                    }));

                return {
                    ...team,
                    players: sortedPlayers
                };
            });

            // Find min and max ratings
            sortedTeamData.forEach(team => {
                team.players.forEach(player => {
                    const rating = currentMatchRatingType === 'utr' ? player.utr_singles : player.usta_dynamic;
                    if (rating) {
                        minRating = Math.min(minRating, rating);
                        maxRating = Math.max(maxRating, rating);
                    }
                });
            });

            // Include each team's court averages in the range so their lines stay on the chart
            const courtAvgLines = getCourtAverageLines(sortedTeamData, 'singles', currentMatchRatingType);
            courtAvgLines.forEach(line => { minRating = Math.min(minRating, line.value); maxRating = Math.max(maxRating, line.value); });

            // Add padding to the range
            const padding = (maxRating - minRating) * 0.1;
            minRating -= padding;
            maxRating += padding;

            // Create SVG
            const width = chartContainer.offsetWidth || 800;
            const height = 500;
            const margin = { top: 20, right: 200, bottom: 70, left: 60 };
            const chartWidth = width - margin.left - margin.right;
            const chartHeight = height - margin.top - margin.bottom;

            let svg = `<svg width="${width}" height="${height}">`;

            // Y-axis (ratings)
            const yScale = (rating) => {
                return margin.top + chartHeight - ((rating - minRating) / (maxRating - minRating)) * chartHeight;
            };

            // X-axis (positions)
            const xScale = (position) => {
                return margin.left + ((position - 0.5) / 6) * chartWidth;
            };

            // Draw grid lines
            for (let i = 0; i <= 5; i++) {
                const y = margin.top + (i / 5) * chartHeight;
                const rating = maxRating - (i / 5) * (maxRating - minRating);
                svg += `<line x1="${margin.left}" y1="${y}" x2="${width - margin.right}" y2="${y}" stroke="#e5e7eb" stroke-width="1"/>`;
                svg += `<text x="${margin.left - 10}" y="${y + 5}" text-anchor="end" font-size="12" fill="#6b7280">${rating.toFixed(1)}</text>`;
            }

            // Draw position labels
            positions.forEach(pos => {
                const x = xScale(pos);
                svg += `<text x="${x}" y="${height - 40}" text-anchor="middle" font-size="12" fill="#6b7280">#${pos}</text>`;
            });

            // Draw axis labels
            const ratingLabel = currentMatchRatingType === 'utr' ? 'Singles UTR' : 'USTA Dynamic Rating';
            // Y-axis label (rotated)
            svg += `<text x="${-height / 2}" y="15" transform="rotate(-90)" text-anchor="middle" font-size="13" font-weight="600" fill="#374151">${ratingLabel}</text>`;
            // X-axis label (below position numbers)
            svg += `<text x="${margin.left + chartWidth / 2}" y="${height - 15}" text-anchor="middle" font-size="13" font-weight="600" fill="#374151">Lineup Position by ${currentMatchRatingType.toUpperCase()}</text>`;

            // Colors for teams (use different colors for home and away)
            const colors = ['#3b82f6', '#ef4444'];

            // Collect all points first to detect overlaps
            const allMatchPoints = [];
            sortedTeamData.forEach((teamData, teamIndex) => {
                const color = colors[teamIndex % colors.length];
                const radius = 7;

                teamData.players.forEach(player => {
                    const rating = currentMatchRatingType === 'utr' ? player.utr_singles : player.usta_dynamic;
                    if (rating) {
                        allMatchPoints.push({
                            teamData,
                            player,
                            position: player.position,
                            rating,
                            color,
                            radius
                        });
                    }
                });
            });

            // Group points by position, considering overlaps within 0.1 rating
            const matchPointGroups = [];
            allMatchPoints.forEach(point => {
                // Find if this point should join an existing group
                let joinedGroup = false;
                for (let group of matchPointGroups) {
                    // Check if same position and within 0.1 rating
                    if (group[0].position === point.position) {
                        const ratingDiff = Math.abs(group[0].rating - point.rating);
                        if (ratingDiff <= 0.1) {
                            group.push(point);
                            joinedGroup = true;
                            break;
                        }
                    }
                }
                // If didn't join a group, create new group
                if (!joinedGroup) {
                    matchPointGroups.push([point]);
                }
            });

            // Draw dots with jitter for overlapping points
            matchPointGroups.forEach(group => {
                group.forEach((point, index) => {
                    let x = xScale(point.position);
                    const y = yScale(point.rating);

                    // If multiple points in group, spread them horizontally
                    if (group.length > 1) {
                        const totalWidth = (group.length - 1) * 12; // 12px between dots
                        const offset = (index * 12) - (totalWidth / 2);
                        x += offset;
                    }

                    svg += `<circle cx="${x}" cy="${y}" r="${point.radius}" fill="${point.color}" opacity="1" class="match-lineup-dot"
                            data-team="${point.teamData.team_name}"
                            data-player="${point.player.name}"
                            data-position="${point.position}"
                            data-utr="${point.player.utr_singles || 'N/A'}"
                            data-usta="${point.player.usta_dynamic || 'N/A'}"
                            style="cursor: pointer;"/>`;
                });
            });

            // Draw team court-average lines
            svg += renderCourtAverageLines(courtAvgLines, 'singles', yScale, margin, width, colors);

            // Draw legend (bottom of the right margin, clear of the average labels)
            let legendY = margin.top + chartHeight - sortedTeamData.length * 25 + 10;
            sortedTeamData.forEach((teamData, teamIndex) => {
                const color = colors[teamIndex % colors.length];

                svg += `<rect x="${width - margin.right + 10}" y="${legendY}" width="15" height="15" fill="${color}"/>`;
                svg += `<text x="${width - margin.right + 30}" y="${legendY + 12}" font-size="12" font-weight="bold" fill="#374151">${teamData.team_name}</text>`;
                legendY += 25;
            });

            svg += '</svg>';
            chartContainer.innerHTML = svg;

            // Add hover tooltips
            const dots = chartContainer.querySelectorAll('.match-lineup-dot');
            dots.forEach(dot => {
                dot.addEventListener('mouseenter', function(e) {
                    const team = this.dataset.team;
                    const player = this.dataset.player;
                    const position = this.dataset.position;
                    const utr = this.dataset.utr;
                    const usta = this.dataset.usta;

                    const tooltip = document.createElement('div');
                    tooltip.id = 'match-lineup-tooltip';
                    tooltip.style.position = 'fixed';
                    tooltip.style.left = e.clientX + 10 + 'px';
                    tooltip.style.top = e.clientY + 10 + 'px';
                    tooltip.style.backgroundColor = '#1f2937';
                    tooltip.style.color = 'white';
                    tooltip.style.padding = '8px 12px';
                    tooltip.style.borderRadius = '6px';
                    tooltip.style.fontSize = '12px';
                    tooltip.style.zIndex = '1000';
                    tooltip.style.pointerEvents = 'none';

                    const ratingLine = currentMatchRatingType === 'utr'
                        ? `<div>UTR: ${utr}</div>`
                        : `<div>UTR: ${utr}</div><div>USTA: ${usta}</div>`;

                    tooltip.innerHTML = `
                        <div style="font-weight: bold;">${player}</div>
                        <div>${team} - #${position}</div>
                        ${ratingLine}
                    `;
                    document.body.appendChild(tooltip);
                });

                dot.addEventListener('mouseleave', function() {
                    const tooltip = document.getElementById('match-lineup-tooltip');
                    if (tooltip) {
                        tooltip.remove();
                    }
                });

                dot.addEventListener('mousemove', function(e) {
                    const tooltip = document.getElementById('match-lineup-tooltip');
                    if (tooltip) {
                        tooltip.style.left = e.clientX + 10 + 'px';
                        tooltip.style.top = e.clientY + 10 + 'px';
                    }
                });
            });
        }

        // Toggle buttons
        const toggleMatchUTR = document.getElementById('toggleMatchUTR');
        const toggleMatchUSTA = document.getElementById('toggleMatchUSTA');
        const matchVerifiedOnlyFilter = document.getElementById('matchVerifiedOnlyFilter');

        if (toggleMatchUTR && toggleMatchUSTA) {
            toggleMatchUTR.addEventListener('click', function() {
                currentMatchRatingType = 'utr';
                toggleMatchUTR.classList.remove('bg-gray-300', 'text-gray-700');
                toggleMatchUTR.classList.add('bg-blue-500', 'text-white');
                toggleMatchUSTA.classList.remove('bg-blue-500', 'text-white');
                toggleMatchUSTA.classList.add('bg-gray-300', 'text-gray-700');
                renderMatchLineupChart();
            });

            toggleMatchUSTA.addEventListener('click', function() {
                currentMatchRatingType = 'usta';
                toggleMatchUSTA.classList.remove('bg-gray-300', 'text-gray-700');
                toggleMatchUSTA.classList.add('bg-blue-500', 'text-white');
                toggleMatchUTR.classList.remove('bg-blue-500', 'text-white');
                toggleMatchUTR.classList.add('bg-gray-300', 'text-gray-700');
                renderMatchLineupChart();
            });
        }

        // Verified filter checkbox
        if (matchVerifiedOnlyFilter) {
            matchVerifiedOnlyFilter.addEventListener('change', function() {
                matchVerifiedOnlyEnabled = this.checked;
                renderMatchLineupChart();
            });
        }

        // Initial render
        renderMatchLineupChart();

        // Re-render on window resize
        window.addEventListener('resize', renderMatchLineupChart);
    @endif

    // Match Doubles Lineup Comparison Chart
    @if($matchDoublesLineupData && count($matchDoublesLineupData) > 0)
        const matchDoublesLineupData = @json($matchDoublesLineupData);
        let currentMatchDoublesRatingType = 'utr';
        let matchDoublesVerifiedOnlyEnabled = false;

        function renderMatchDoublesLineupChart() {
            const chartContainer = document.getElementById('matchDoublesLineupChart');
            if (!chartContainer) return;

            const positions = [1, 2, 3, 4, 5, 6, 7, 8];
            let minRating = Infinity;
            let maxRating = -Infinity;

            // Sort and position players based on selected rating type
            const sortedTeamData = matchDoublesLineupData.map(team => {
                // Sort players by selected rating (highest first)
                const sortedPlayers = [...team.players]
                    .filter(player => {
                        const rating = currentMatchDoublesRatingType === 'utr' ? player.utr_doubles : player.usta_dynamic;
                        if (rating == null) return false;

                        // If verified filter is enabled and viewing UTR, only show verified players
                        if (matchDoublesVerifiedOnlyEnabled && currentMatchDoublesRatingType === 'utr') {
                            return player.utr_doubles_reliable === true;
                        }

                        return true;
                    })
                    .sort((a, b) => {
                        const ratingA = currentMatchDoublesRatingType === 'utr' ? a.utr_doubles : a.usta_dynamic;
                        const ratingB = currentMatchDoublesRatingType === 'utr' ? b.utr_doubles : b.usta_dynamic;
                        return ratingB - ratingA; // Descending order
                    })
                    .slice(0, 8) // Top 8 only
                    .map((player, index) => ({
                        ...player,
                        position: index + 1
                    }));

                return {
                    ...team,
                    players: sortedPlayers
                };
            });

            // Find min and max ratings
            sortedTeamData.forEach(team => {
                team.players.forEach(player => {
                    const rating = currentMatchDoublesRatingType === 'utr' ? player.utr_doubles : player.usta_dynamic;
                    if (rating) {
                        minRating = Math.min(minRating, rating);
                        maxRating = Math.max(maxRating, rating);
                    }
                });
            });

            // Include each team's court averages in the range so their lines stay on the chart
            const courtAvgLines = getCourtAverageLines(sortedTeamData, 'doubles', currentMatchDoublesRatingType);
            courtAvgLines.forEach(line => { minRating = Math.min(minRating, line.value); maxRating = Math.max(maxRating, line.value); });

            // Add padding to the range
            const padding = (maxRating - minRating) * 0.1;
            minRating -= padding;
            maxRating += padding;

            // Create SVG
            const width = chartContainer.offsetWidth || 800;
            const height = 500;
            const margin = { top: 20, right: 200, bottom: 70, left: 60 };
            const chartWidth = width - margin.left - margin.right;
            const chartHeight = height - margin.top - margin.bottom;

            let svg = `<svg width="${width}" height="${height}">`;

            // Y-axis (ratings)
            const yScale = (rating) => {
                return margin.top + chartHeight - ((rating - minRating) / (maxRating - minRating)) * chartHeight;
            };

            // X-axis (positions)
            const xScale = (position) => {
                return margin.left + ((position - 0.5) / 8) * chartWidth;
            };

            // Draw grid lines
            for (let i = 0; i <= 5; i++) {
                const y = margin.top + (i / 5) * chartHeight;
                const rating = maxRating - (i / 5) * (maxRating - minRating);
                svg += `<line x1="${margin.left}" y1="${y}" x2="${width - margin.right}" y2="${y}" stroke="#e5e7eb" stroke-width="1"/>`;
                svg += `<text x="${margin.left - 10}" y="${y + 5}" text-anchor="end" font-size="12" fill="#6b7280">${rating.toFixed(1)}</text>`;
            }

            // Draw position labels
            positions.forEach(pos => {
                const x = xScale(pos);
                svg += `<text x="${x}" y="${height - 40}" text-anchor="middle" font-size="12" fill="#6b7280">#${pos}</text>`;
            });

            // Draw axis labels
            const ratingLabel = currentMatchDoublesRatingType === 'utr' ? 'Doubles UTR' : 'USTA Dynamic Rating';
            // Y-axis label (rotated)
            svg += `<text x="${-height / 2}" y="15" transform="rotate(-90)" text-anchor="middle" font-size="13" font-weight="600" fill="#374151">${ratingLabel}</text>`;
            // X-axis label (below position numbers)
            svg += `<text x="${margin.left + chartWidth / 2}" y="${height - 15}" text-anchor="middle" font-size="13" font-weight="600" fill="#374151">Lineup Position by ${currentMatchDoublesRatingType.toUpperCase()}</text>`;

            // Colors for teams
            const colors = ['#3b82f6', '#ef4444'];

            // Collect all points first to detect overlaps
            const allMatchDoublesPoints = [];
            sortedTeamData.forEach((teamData, teamIndex) => {
                const color = colors[teamIndex % colors.length];
                const radius = 6;
                const opacity = 0.8;

                teamData.players.forEach(player => {
                    const rating = currentMatchDoublesRatingType === 'utr' ? player.utr_doubles : player.usta_dynamic;
                    if (rating) {
                        allMatchDoublesPoints.push({
                            teamData,
                            player,
                            position: player.position,
                            rating,
                            color,
                            opacity,
                            radius
                        });
                    }
                });
            });

            // Group points by position, considering overlaps within 0.1 rating
            const matchDoublesPointGroups = [];
            allMatchDoublesPoints.forEach(point => {
                // Find if this point should join an existing group
                let joinedGroup = false;
                for (let group of matchDoublesPointGroups) {
                    // Check if same position and within 0.1 rating
                    if (group[0].position === point.position) {
                        const ratingDiff = Math.abs(group[0].rating - point.rating);
                        if (ratingDiff <= 0.1) {
                            group.push(point);
                            joinedGroup = true;
                            break;
                        }
                    }
                }
                // If didn't join a group, create new group
                if (!joinedGroup) {
                    matchDoublesPointGroups.push([point]);
                }
            });

            // Draw dots with jitter for overlapping points
            matchDoublesPointGroups.forEach(group => {
                group.forEach((point, index) => {
                    let x = xScale(point.position);
                    const y = yScale(point.rating);

                    // If multiple points in group, spread them horizontally
                    if (group.length > 1) {
                        const totalWidth = (group.length - 1) * 12; // 12px between dots
                        const offset = (index * 12) - (totalWidth / 2);
                        x += offset;
                    }

                    svg += `<circle cx="${x}" cy="${y}" r="${point.radius}" fill="${point.color}" opacity="${point.opacity}" class="match-doubles-lineup-dot"
                            data-team="${point.teamData.team_name}"
                            data-player="${point.player.name}"
                            data-position="${point.position}"
                            data-utr="${point.player.utr_doubles || 'N/A'}"
                            data-usta="${point.player.usta_dynamic || 'N/A'}"
                            style="cursor: pointer;"/>`;
                });
            });

            // Draw team court-average lines
            svg += renderCourtAverageLines(courtAvgLines, 'doubles', yScale, margin, width, colors);

            // Draw legend (bottom of the right margin, clear of the average labels)
            let legendY = margin.top + chartHeight - sortedTeamData.length * 25 + 10;
            sortedTeamData.forEach((teamData, teamIndex) => {
                const color = colors[teamIndex % colors.length];

                svg += `<rect x="${width - margin.right + 10}" y="${legendY}" width="15" height="15" fill="${color}"/>`;
                svg += `<text x="${width - margin.right + 30}" y="${legendY + 12}" font-size="12" fill="#374151">${teamData.team_name}</text>`;
                legendY += 25;
            });

            svg += '</svg>';
            chartContainer.innerHTML = svg;

            // Add hover tooltips
            const dots = chartContainer.querySelectorAll('.match-doubles-lineup-dot');
            dots.forEach(dot => {
                dot.addEventListener('mouseenter', function(e) {
                    const team = this.dataset.team;
                    const player = this.dataset.player;
                    const position = this.dataset.position;
                    const utr = this.dataset.utr;
                    const usta = this.dataset.usta;

                    const tooltip = document.createElement('div');
                    tooltip.id = 'match-doubles-lineup-tooltip';
                    tooltip.style.position = 'fixed';
                    tooltip.style.left = e.clientX + 10 + 'px';
                    tooltip.style.top = e.clientY + 10 + 'px';
                    tooltip.style.backgroundColor = '#1f2937';
                    tooltip.style.color = 'white';
                    tooltip.style.padding = '8px 12px';
                    tooltip.style.borderRadius = '6px';
                    tooltip.style.fontSize = '12px';
                    tooltip.style.zIndex = '1000';
                    tooltip.style.pointerEvents = 'none';

                    const ratingLine = currentMatchDoublesRatingType === 'utr'
                        ? `<div>UTR Doubles: ${utr}</div>`
                        : `<div>UTR Doubles: ${utr}</div><div>USTA: ${usta}</div>`;

                    tooltip.innerHTML = `
                        <div style="font-weight: bold;">${player}</div>
                        <div>${team} - #${position}</div>
                        ${ratingLine}
                    `;
                    document.body.appendChild(tooltip);
                });

                dot.addEventListener('mouseleave', function() {
                    const tooltip = document.getElementById('match-doubles-lineup-tooltip');
                    if (tooltip) {
                        tooltip.remove();
                    }
                });

                dot.addEventListener('mousemove', function(e) {
                    const tooltip = document.getElementById('match-doubles-lineup-tooltip');
                    if (tooltip) {
                        tooltip.style.left = e.clientX + 10 + 'px';
                        tooltip.style.top = e.clientY + 10 + 'px';
                    }
                });
            });
        }

        // Toggle buttons
        const toggleMatchDoublesUTR = document.getElementById('toggleMatchDoublesUTR');
        const toggleMatchDoublesUSTA = document.getElementById('toggleMatchDoublesUSTA');
        const matchDoublesVerifiedOnlyFilter = document.getElementById('matchDoublesVerifiedOnlyFilter');

        if (toggleMatchDoublesUTR && toggleMatchDoublesUSTA) {
            toggleMatchDoublesUTR.addEventListener('click', function() {
                currentMatchDoublesRatingType = 'utr';
                toggleMatchDoublesUTR.classList.remove('bg-gray-300', 'text-gray-700');
                toggleMatchDoublesUTR.classList.add('bg-blue-500', 'text-white');
                toggleMatchDoublesUSTA.classList.remove('bg-blue-500', 'text-white');
                toggleMatchDoublesUSTA.classList.add('bg-gray-300', 'text-gray-700');
                renderMatchDoublesLineupChart();
            });

            toggleMatchDoublesUSTA.addEventListener('click', function() {
                currentMatchDoublesRatingType = 'usta';
                toggleMatchDoublesUSTA.classList.remove('bg-gray-300', 'text-gray-700');
                toggleMatchDoublesUSTA.classList.add('bg-blue-500', 'text-white');
                toggleMatchDoublesUTR.classList.remove('bg-blue-500', 'text-white');
                toggleMatchDoublesUTR.classList.add('bg-gray-300', 'text-gray-700');
                renderMatchDoublesLineupChart();
            });
        }

        // Verified filter checkbox
        if (matchDoublesVerifiedOnlyFilter) {
            matchDoublesVerifiedOnlyFilter.addEventListener('change', function() {
                matchDoublesVerifiedOnlyEnabled = this.checked;
                renderMatchDoublesLineupChart();
            });
        }

        // Initial render
        renderMatchDoublesLineupChart();

        // Re-render on window resize
        window.addEventListener('resize', renderMatchDoublesLineupChart);
    @endif
    });

    // Mobile sort controls
    (function() {
        const mobileSortField = document.getElementById('mobileSortField');
        const mobileSortDirection = document.getElementById('mobileSortDirection');

        if (mobileSortField) {
            mobileSortField.addEventListener('change', function() {
                const url = new URL(window.location);
                url.searchParams.set('sort', this.value);
                window.location = url;
            });
        }

        if (mobileSortDirection) {
            mobileSortDirection.addEventListener('click', function() {
                const currentDirection = this.getAttribute('data-direction');
                const newDirection = currentDirection === 'asc' ? 'desc' : 'asc';
                const url = new URL(window.location);
                url.searchParams.set('direction', newDirection);
                window.location = url;
            });
        }
    })();

    // Player Links Modal
    window.openPlayerLinksModal = function(playerId, playerName, utrId, tennisRecordLink) {
        const modal = document.getElementById('playerLinksModal');
        if (!modal) return;

        document.getElementById('playerLinksModalTitle').textContent = playerName + ' - Links';

        let linksHtml = `
            <a href="/players/${playerId}" class="flex items-center space-x-3 p-3 bg-blue-50 hover:bg-blue-100 rounded border border-blue-200 transition">
                <span class="text-3xl">👤</span>
                <div>
                    <div class="font-semibold text-gray-800">Player Profile</div>
                    <div class="text-xs text-gray-500">View full profile</div>
                </div>
            </a>
        `;

        if (utrId) {
            linksHtml += `
                <a href="https://app.utrsports.net/profiles/${utrId}" target="_blank" rel="noopener noreferrer" class="flex items-center space-x-3 p-3 bg-gray-50 hover:bg-gray-100 rounded border border-gray-200 transition">
                    <img src="{{ asset('images/utr_logo.avif') }}" alt="UTR Profile" class="h-8 w-8">
                    <div>
                        <div class="font-semibold text-gray-800">UTR Profile</div>
                        <div class="text-xs text-gray-500">View on UTR Sports</div>
                    </div>
                </a>
            `;
        }

        if (tennisRecordLink) {
            linksHtml += `
                <a href="${tennisRecordLink}" target="_blank" rel="noopener noreferrer" class="flex items-center space-x-3 p-3 bg-gray-50 hover:bg-gray-100 rounded border border-gray-200 transition">
                    <span class="text-3xl">🎾</span>
                    <div>
                        <div class="font-semibold text-gray-800">Tennis Record</div>
                        <div class="text-xs text-gray-500">View match history</div>
                    </div>
                </a>
            `;
        }

        document.getElementById('playerLinksModalContent').innerHTML = linksHtml;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };

    window.closePlayerLinksModal = function() {
        const modal = document.getElementById('playerLinksModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    };

    document.addEventListener('click', function(e) {
        const modal = document.getElementById('playerLinksModal');
        if (modal && e.target === modal) {
            closePlayerLinksModal();
        }
    });
    // UTR verified filters on the Match Players table
    (function() {
        const filterSingles = document.getElementById('filterSinglesReliable');
        const filterDoubles = document.getElementById('filterDoublesReliable');
        if (!filterSingles || !filterDoubles) return;
        let singlesActive = {{ request('singles_verified') ? 'true' : 'false' }};
        let doublesActive = {{ request('doubles_verified') ? 'true' : 'false' }};

        function applyVerifiedFilters() {
            let rank = 1;
            document.querySelectorAll('.match-player-row').forEach(row => {
                const show = (!singlesActive || row.dataset.singlesReliable === '1')
                    && (!doublesActive || row.dataset.doublesReliable === '1');
                row.style.display = show ? '' : 'none';
                if (show) row.querySelector('.match-player-rank').textContent = rank++;
            });
        }

        function update() {
            filterSingles.classList.toggle('text-green-600', singlesActive);
            filterSingles.classList.toggle('text-gray-400', !singlesActive);
            filterDoubles.classList.toggle('text-green-600', doublesActive);
            filterDoubles.classList.toggle('text-gray-400', !doublesActive);

            const url = new URL(window.location);
            singlesActive ? url.searchParams.set('singles_verified', '1') : url.searchParams.delete('singles_verified');
            doublesActive ? url.searchParams.set('doubles_verified', '1') : url.searchParams.delete('doubles_verified');
            url.hash = 'players';
            window.history.replaceState({}, '', url.toString());

            // Keep the filters on the sort links
            document.querySelectorAll('a[href*="sort="][href$="#players"]').forEach(link => {
                const linkUrl = new URL(link.href);
                singlesActive ? linkUrl.searchParams.set('singles_verified', '1') : linkUrl.searchParams.delete('singles_verified');
                doublesActive ? linkUrl.searchParams.set('doubles_verified', '1') : linkUrl.searchParams.delete('doubles_verified');
                link.href = linkUrl.toString();
            });

            applyVerifiedFilters();
        }

        filterSingles.addEventListener('click', e => { e.stopPropagation(); singlesActive = !singlesActive; update(); });
        filterDoubles.addEventListener('click', e => { e.stopPropagation(); doublesActive = !doublesActive; update(); });
        applyVerifiedFilters();
    })();
</script>

<!-- Player Links Modal -->
<div id="playerLinksModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 w-full max-w-sm mx-4">
        <div class="flex justify-between items-center mb-4">
            <h3 id="playerLinksModalTitle" class="text-lg font-medium text-gray-900">Player Links</h3>
            <button onclick="closePlayerLinksModal()" class="text-gray-400 hover:text-gray-600">
                <span class="sr-only">Close</span>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div id="playerLinksModalContent" class="space-y-3"></div>
        <div class="mt-4 flex justify-end">
            <button onclick="closePlayerLinksModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 font-semibold py-2 px-4 rounded">
                Close
            </button>
        </div>
    </div>
</div>

<button id="back-to-top"
    onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
    class="fixed bottom-6 right-6 z-50 bg-blue-600 hover:bg-blue-700 text-white rounded-full w-10 h-10 flex items-center justify-center shadow-lg opacity-0 pointer-events-none transition-opacity duration-200"
    aria-label="Back to top">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z" clip-rule="evenodd" />
    </svg>
</button>
<script>
    (function () {
        var btn = document.getElementById('back-to-top');
        window.addEventListener('scroll', function () {
            if (window.scrollY > 300) {
                btn.classList.remove('opacity-0', 'pointer-events-none');
            } else {
                btn.classList.add('opacity-0', 'pointer-events-none');
            }
        }, { passive: true });
    })();
</script>
@endsection
