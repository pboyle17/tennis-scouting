@extends('layouts.app')

@section('title', $league->name)

@section('content')
<div class="scroll-smooth" style="scroll-padding-top: 5rem;">
    <div class="container mx-auto px-4 py-6 md:p-6">
        <h1 id="league-page-title" class="text-3xl font-bold mb-6 text-center text-gray-800">
            <a href="{{ route('leagues.show', $league->id) }}" class="hover:text-blue-600 transition-colors cursor-pointer">
                {{ $league->name }}
            </a>
        </h1>
    </div>

    <!-- Section Navigation Tabs -->
    <div class="sticky top-14 z-40 bg-gray-100 shadow-sm mb-6" style="position: -webkit-sticky; position: sticky;">
        <div class="container mx-auto px-4 md:px-6 relative">
            <span id="sticky-league-name"
                  class="absolute left-4 top-1/2 -translate-y-1/2 text-sm font-semibold text-gray-500 truncate max-w-[30%] hidden opacity-0 transition-opacity duration-200 pointer-events-none">
                {{ $league->name }}
            </span>
            <div class="flex justify-center border-b border-gray-200">
                <nav class="flex space-x-8">
                    <a href="#standings" class="py-3 px-1 border-b-2 border-transparent hover:border-blue-500 text-gray-600 hover:text-blue-600 font-medium transition">
                        Standings
                    </a>
                    <a href="#teams" class="py-3 px-1 border-b-2 border-transparent hover:border-blue-500 text-gray-600 hover:text-blue-600 font-medium transition">
                        Insights
                    </a>
                    <a href="#players" class="py-3 px-1 border-b-2 border-transparent hover:border-blue-500 text-gray-600 hover:text-blue-600 font-medium transition">
                        Players
                    </a>
                    <a href="#matches" class="py-3 px-1 border-b-2 border-transparent hover:border-blue-500 text-gray-600 hover:text-blue-600 font-medium transition">
                        Matches
                    </a>
                </nav>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // League name fade-in on scroll
            var title = document.getElementById('league-page-title');
            var label = document.getElementById('sticky-league-name');
            if (title && label) {
                new IntersectionObserver(function (entries) {
                    var visible = entries[0].isIntersecting;
                    if (visible) {
                        label.classList.add('opacity-0');
                        setTimeout(function () { label.classList.add('hidden'); }, 200);
                    } else if (window.innerWidth >= 768) {
                        label.classList.remove('hidden');
                        requestAnimationFrame(function () { label.classList.remove('opacity-0'); });
                    }
                }, { threshold: 0 }).observe(title);
            }

            // Active tab highlighting based on scroll position
            var sections = ['standings', 'teams', 'players', 'matches'];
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

            // Set active immediately on click
            sections.forEach(function (id) {
                if (tabLinks[id]) tabLinks[id].addEventListener('click', function () { setActiveTab(id); });
            });

            // Track active tab based on scroll position relative to sticky headers
            var stickyTabBar = document.querySelector('.sticky.top-14');
            function updateActiveTab() {
                // If at the bottom of the page, activate the last section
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
        });
    </script>

    <div class="container mx-auto px-4 md:p-6">

    @if(session('success'))
        <div class="bg-green-100 text-green-700 p-4 rounded mb-4 font-semibold">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if(session('status'))
        <div class="bg-blue-100 text-blue-700 p-4 rounded mb-4 font-semibold">
            ℹ {{ session('status') }}
        </div>
    @endif

    @if(session('error'))
        <div class="bg-red-100 text-red-700 p-4 rounded mb-4 font-semibold">
            ✖ {{ session('error') }}
        </div>
    @endif

    <!-- Tennis Record League Creation Progress -->
    <div id="leagueProgressContainer" class="hidden mb-4 bg-purple-50 border border-purple-200 rounded-lg p-4">
        <div class="flex items-center mb-2">
            <div class="animate-spin rounded-full h-4 w-4 border-b-2 border-purple-600 mr-2"></div>
            <span class="text-sm font-medium text-purple-800" id="leagueProgressTitle">Creating teams from Tennis Record league...</span>
        </div>
        <div class="w-full bg-gray-200 rounded-full h-3 mb-2">
            <div id="leagueProgressBar" class="bg-purple-600 h-3 rounded-full transition-all duration-300" style="width: 0%"></div>
        </div>
        <div class="text-xs text-gray-600">
            <div id="leagueProgressMessage">Starting...</div>
            <div id="leagueProgressDetails" class="mt-1 text-gray-500"></div>
        </div>
    </div>

    <!-- Tennis Record Profile Sync Progress -->
    <div id="trSyncProgressContainer" class="hidden mb-4 bg-orange-50 border border-orange-200 rounded-lg p-4">
        <div class="flex items-center mb-2">
            <div class="animate-spin rounded-full h-4 w-4 border-b-2 border-orange-600 mr-2"></div>
            <span class="text-sm font-medium text-orange-800" id="trSyncProgressTitle">Syncing Tennis Record profiles...</span>
        </div>
        <div class="w-full bg-gray-200 rounded-full h-3 mb-2">
            <div id="trSyncProgressBar" class="bg-orange-600 h-3 rounded-full transition-all duration-300" style="width: 0%"></div>
        </div>
        <div class="text-xs text-gray-600">
            <div id="trSyncProgressMessage">Starting...</div>
            <div id="trSyncProgressDetails" class="mt-1 text-gray-500"></div>
        </div>
    </div>

    <!-- UTR Search Results -->
    @if(session('utr_search_results'))
        <div class="mb-6">
            <!-- Success notification area (fixed so toasts don't shift the page) -->
            <div id="utr-success-notifications" class="fixed top-20 right-4 z-50 flex flex-col items-end gap-2 max-w-sm pointer-events-none"></div>

            @foreach(session('utr_search_results') as $searchResult)
                @php
                    $player = $searchResult['player'];
                    $results = $searchResult['results'];
                @endphp

                <div class="bg-white p-6 rounded-lg shadow mb-4" id="player-results-{{ $player['id'] }}">
                    <h3 class="text-lg font-semibold mb-4">
                        UTR ID Search Results for {{ $player['first_name'] }} {{ $player['last_name'] }}
                        <span class="text-sm text-gray-600 font-normal">({{ $player['team_name'] }})</span>
                    </h3>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Name</th>
                                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Location</th>
                                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Singles UTR</th>
                                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Doubles UTR</th>
                                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">UTR ID</th>
                                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach($results as $hit)
                                    @php
                                        $source = $hit['source'] ?? [];
                                        $firstName = $source['firstName'] ?? '';
                                        $lastName = $source['lastName'] ?? '';
                                        $location = $source['location']['display'] ?? '';
                                        $singlesUtr = $source['singlesUtr'] ?? 0;
                                        $doublesUtr = $source['doublesUtr'] ?? 0;
                                        $singlesReliability = $source['ratingProgressSingles'] ?? 0;
                                        $doublesReliability = $source['ratingProgressDoubles'] ?? 0;
                                        $utrId = $source['id'] ?? '';

                                        // Check if this is a single result with matching names (auto-selected)
                                        $isSingleMatch = count($results) === 1 &&
                                                        strtolower(trim($firstName)) === strtolower(trim($player['first_name'])) &&
                                                        strtolower(trim($lastName)) === strtolower(trim($player['last_name']));
                                    @endphp
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-2 text-sm">{{ $firstName }} {{ $lastName }}</td>
                                        <td class="px-4 py-2 text-sm">{{ $location }}</td>
                                        <td class="px-4 py-2 text-sm">
                                            {{ number_format($singlesUtr, 2) }}
                                            @if($singlesReliability == 100)
                                                <span class="text-green-600 font-bold" title="100% Reliable">✓</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2 text-sm">
                                            {{ number_format($doublesUtr, 2) }}
                                            @if($doublesReliability == 100)
                                                <span class="text-green-600 font-bold" title="100% Reliable">✓</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2 text-sm">
                                            <a href="https://app.utrsports.net/profiles/{{ $utrId }}" target="_blank" class="text-blue-600 hover:underline">
                                                {{ $utrId }}
                                            </a>
                                        </td>
                                        <td class="px-4 py-2 text-sm">
                                            @if($isSingleMatch)
                                                <span class="bg-gray-400 text-white text-xs px-3 py-1 rounded cursor-not-allowed">
                                                    Auto-Selected
                                                </span>
                                            @else
                                                <form class="utr-selection-form" data-player-id="{{ $player['id'] }}" data-player-name="{{ $player['first_name'] }} {{ $player['last_name'] }}" data-action="{{ route('leagues.setPlayerUtrData', ['league' => $league->id, 'player' => $player['id']]) }}" style="display:inline;">
                                                    @csrf
                                                    <input type="hidden" name="utr_id" value="{{ $utrId }}">
                                                    <input type="hidden" name="singles_utr" value="{{ $singlesUtr }}">
                                                    <input type="hidden" name="doubles_utr" value="{{ $doublesUtr }}">
                                                    <input type="hidden" name="singles_reliability" value="{{ $singlesReliability }}">
                                                    <input type="hidden" name="doubles_reliability" value="{{ $doublesReliability }}">
                                                    <button type="submit" class="bg-green-500 hover:bg-green-600 text-white text-xs px-3 py-1 rounded">
                                                        Use This
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="flex justify-end mb-4 space-x-2">
        @env('local')
            <button id="toggleAddTeams" class="bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-4 rounded cursor-pointer">
                + Add Teams
            </button>
        @endenv
        @if($league->usta_link)
            <a href="{{ $league->usta_link }}" target="_blank" class="bg-indigo-500 hover:bg-indigo-600 text-white font-semibold py-2 px-4 rounded">
                🔗 USTA Link
            </a>
        @endif
        @if($league->tennis_record_link)
            <a href="{{ $league->tennis_record_link }}" target="_blank" class="bg-teal-500 hover:bg-teal-600 text-white font-semibold py-2 px-4 rounded">
                🔗 Tennis Record
            </a>
            @env('local')
                <form method="POST" action="{{ route('leagues.createTeamsFromLeague', $league->id) }}" style="display:inline;" onsubmit="return confirm('This will scrape all teams from the Tennis Record league page and create them if they don\'t exist.\n\nThis may take several minutes. Continue?');">
                    @csrf
                    <button type="submit" class="bg-purple-500 hover:bg-purple-600 text-white font-semibold py-2 px-4 rounded cursor-pointer">
                        🎾 Import League Teams
                    </button>
                </form>
            @endenv
        @endif
        @env('local')
            <a href="{{ route('leagues.edit', $league->id) }}" class="bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 px-4 rounded">
                Edit League
            </a>
            <form method="POST" action="{{ route('leagues.destroy', $league->id) }}" onsubmit="return confirm('Are you sure you want to delete this league? Teams will not be deleted.');" class="inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="bg-red-500 hover:bg-red-600 text-white font-semibold py-2 px-4 rounded cursor-pointer">
                    Delete League
                </button>
            </form>
        @endenv
    </div>

    <!-- Add Teams Section -->
    @env('local')
        <div id="addTeamsSection" class="bg-white rounded-lg shadow mb-6 hidden">
            <div class="p-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-semibold text-gray-800">Add Teams to League</h2>
                    <button id="closeAddTeams" class="text-gray-500 hover:text-gray-700 text-2xl font-bold">&times;</button>
                </div>

                @if($availableTeams->count() > 0)
                    <form method="POST" action="{{ route('leagues.addTeams', $league->id) }}" id="addTeamsForm">
                        @csrf

                        <div class="mb-4">
                            <input type="text" id="teamSearch" placeholder="Search teams..." class="w-full border rounded p-2">
                        </div>

                        <div class="mb-4 flex space-x-2">
                            <button type="button" id="selectAllTeams" class="bg-gray-500 hover:bg-gray-600 text-white text-sm py-1 px-3 rounded">
                                Select All
                            </button>
                            <button type="button" id="clearAllTeams" class="bg-gray-500 hover:bg-gray-600 text-white text-sm py-1 px-3 rounded">
                                Clear All
                            </button>
                            <span id="selectedCount" class="text-sm text-gray-600 py-1">0 selected</span>
                        </div>

                        <div class="max-h-96 overflow-y-auto border rounded p-4 mb-4">
                            @foreach($availableTeams as $team)
                                <div class="team-item mb-2">
                                    <label class="flex items-center hover:bg-gray-50 p-2 rounded cursor-pointer">
                                        <input type="checkbox" name="team_ids[]" value="{{ $team->id }}" class="team-checkbox mr-3">
                                        <span class="team-name">{{ $team->name }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>

                        <button type="submit" class="bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-4 rounded w-full">
                            Add Selected Teams
                        </button>
                    </form>
                @else
                    <p class="text-gray-600">No available teams to add. All teams are either in this league or assigned to other leagues.</p>
                @endif
            </div>
        </div>
    @endenv

    <!-- Team Standings -->
    <div id="standings" class="relative -top-20 invisible h-0"></div>
    <div class="mb-10">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Team Standings</h2>
        @if(count($teamStandings) > 0)
            <p class="text-xs text-gray-500 mb-3">* Calculation of game-winning percentage does not include defaulted matches.</p>
            <div class="overflow-x-auto rounded-lg border border-gray-200">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100 text-gray-600 uppercase text-xs font-semibold">
                        <tr>
                            <th class="px-4 py-3 text-left">Team</th>
                            <th class="px-4 py-3 text-center">Wins</th>
                            <th class="px-4 py-3 text-center">Losses</th>
                            <th class="hidden md:table-cell px-4 py-3 text-center">Indiv. Wins</th>
                            <th class="hidden md:table-cell px-4 py-3 text-center">Indiv. Losses</th>
                            <th class="hidden md:table-cell px-4 py-3 text-center">Sets Won</th>
                            <th class="hidden md:table-cell px-4 py-3 text-center">Sets Lost</th>
                            <th class="hidden md:table-cell px-4 py-3 text-center">Games Won</th>
                            <th class="hidden md:table-cell px-4 py-3 text-center">Games Lost</th>
                            <th class="hidden md:table-cell px-4 py-3 text-center">Defaults</th>
                            <th class="px-4 py-3 text-center">Games Won %</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($teamStandings as $standing)
                            @php
                                $gamesTotal = $standing['games_won'] + $standing['games_lost'];
                                $gamesPctTotal = $standing['games_won_pct'] + $standing['games_lost_pct'];
                                $gamesPct = $gamesPctTotal > 0 ? ($standing['games_won_pct'] / $gamesPctTotal) * 100 : null;
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-medium"><a href="{{ route('teams.show', $standing['team']->id) }}" class="text-blue-600 hover:underline">{{ $standing['team']->name }}</a></td>
                                <td class="px-4 py-3 text-center text-gray-700">{{ $standing['wins'] }}</td>
                                <td class="px-4 py-3 text-center text-gray-700">{{ $standing['losses'] }}</td>
                                <td class="hidden md:table-cell px-4 py-3 text-center text-gray-700">{{ $standing['indiv_wins'] }}</td>
                                <td class="hidden md:table-cell px-4 py-3 text-center text-gray-700">{{ $standing['indiv_losses'] }}</td>
                                <td class="hidden md:table-cell px-4 py-3 text-center text-gray-700">{{ $standing['sets_won'] }}</td>
                                <td class="hidden md:table-cell px-4 py-3 text-center text-gray-700">{{ $standing['sets_lost'] }}</td>
                                <td class="hidden md:table-cell px-4 py-3 text-center text-gray-700">{{ $standing['games_won'] }}</td>
                                <td class="hidden md:table-cell px-4 py-3 text-center text-gray-700">{{ $standing['games_lost'] }}</td>
                                <td class="hidden md:table-cell px-4 py-3 text-center text-gray-700">{{ $standing['defaults'] }}</td>
                                <td class="px-4 py-3 text-center text-gray-700">
                                    {{ $gamesPct !== null ? number_format($gamesPct, 2) . '%' : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-gray-500 text-sm">No match data available yet.</p>
        @endif
    </div>

    <!-- Teams Table -->
    <div id="teams" class="relative -top-20 invisible h-0"></div>
    <!-- Mobile Card View -->
    <div class="md:hidden space-y-4 mb-6 px-2">
        <div class="bg-blue-50 border-l-4 border-blue-400 p-3 mb-4 text-xs">
            <p class="text-gray-700">
                <span class="font-semibold">Team Comparison:</span> <span class="text-green-600 font-semibold">Green (+)</span> = above league avg, <span class="text-red-600 font-semibold">Red (-)</span> = below league avg.
            </p>
            <div class="mt-2">@include('partials.rating-toggle')</div>
        </div>
        @forelse ($league->teams as $team)
            @php
                $teamFilter = '?' . http_build_query(['teams' => [$team->id]]);
                // Calculate court stats for this team (same logic as desktop)
                $teamCourtStats = [];

                // Get all matches for this team
                $teamMatchIds = \App\Models\TennisMatch::where(function($query) use ($team) {
                    $query->where('home_team_id', $team->id)
                          ->orWhere('away_team_id', $team->id);
                })->pluck('id');

                // Get all courts for these matches
                $teamCourts = \App\Models\Court::whereIn('tennis_match_id', $teamMatchIds)
                    ->with('courtPlayers')
                    ->get();

                // Group courts by type and number
                $courtGroups = $teamCourts->groupBy(function($court) {
                    return $court->court_type . '_' . $court->court_number;
                });

                foreach ($courtGroups as $key => $courts) {
                    list($courtType, $courtNumber) = explode('_', $key);

                    // Get all court players for this group (only for this team)
                    $allCourtPlayers = $courts->reject->is_default->flatMap(function($court) use ($team) {
                        return $court->courtPlayers->where('team_id', $team->id);
                    });

                    // Calculate averages based on court type
                    if ($courtType === 'singles') {
                        $avgUtr = $allCourtPlayers->filter(fn($cp) => \App\Models\CourtPlayer::isUsableUtr($cp->utr_singles_rating))->avg('utr_singles_rating');
                    } else {
                        $avgUtr = $allCourtPlayers->filter(fn($cp) => \App\Models\CourtPlayer::isUsableUtr($cp->utr_doubles_rating))->avg('utr_doubles_rating');
                    }

                    $avgUsta = $allCourtPlayers->whereNotNull('usta_dynamic_rating')->where('usta_dynamic_rating', '>', 0)->avg('usta_dynamic_rating');

                    $teamCourtStats[$key] = [
                        'avg_utr' => $avgUtr,
                        'avg_usta' => $avgUsta,
                    ];
                }
            @endphp
            <div class="bg-white rounded-lg shadow p-4">
                <div class="mb-3">
                    <a href="{{ route('teams.show', $team->id) }}" class="text-lg font-semibold text-blue-600 hover:underline">
                        {{ $team->name }}
                    </a>
                    @php
                        $teamPlayersWithoutUtrId = $team->players->whereNull('utr_id')->count();
                    @endphp
                    @if($teamPlayersWithoutUtrId > 0)
                        <form method="POST" action="{{ route('leagues.findMissingUtrIdsForTeam', [$league->id, $team->id]) }}" style="display:inline;" class="ml-2">
                            @csrf
                            <button type="submit" class="text-blue-600 hover:text-blue-800 text-xs cursor-pointer" title="Find UTR IDs for {{ $teamPlayersWithoutUtrId }} player(s)">
                                🔍 Find UTR IDs ({{ $teamPlayersWithoutUtrId }})
                            </button>
                        </form>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <!-- Singles #1 -->
                    <div class="bg-gray-50 rounded p-2">
                        <div class="font-semibold text-gray-600 mb-1">Singles #1</div>
                        @if(isset($teamCourtStats['singles_1']) && ($teamCourtStats['singles_1']['avg_usta'] || $teamCourtStats['singles_1']['avg_utr']))
                            @php
                                $leagueAvgUtr = collect($courtStats)->where('court_type', 'singles')->where('court_number', 1)->first()['avg_utr_singles'] ?? null;
                                $leagueAvgUsta = collect($courtStats)->where('court_type', 'singles')->where('court_number', 1)->first()['avg_usta_dynamic'] ?? null;
                                $teamUtr = $teamCourtStats['singles_1']['avg_utr'];
                                $teamUsta = $teamCourtStats['singles_1']['avg_usta'];
                                $utrDiff = $teamUtr && $leagueAvgUtr ? $teamUtr - $leagueAvgUtr : null;
                                $ustaDiff = $teamUsta && $leagueAvgUsta ? $teamUsta - $leagueAvgUsta : null;
                            @endphp
                            <a href="{{ route('leagues.courtResults', [$league->id, 'singles', 1]) }}{{ $teamFilter }}" class="block text-gray-700 hover:text-blue-600">
                                <div class="rating-utr">UTR: {{ $teamUtr ? number_format($teamUtr, 2) : '-' }}
                                    @if($utrDiff !== null)
                                        <span class="{{ $utrDiff >= 0 ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold' }}">({{ $utrDiff >= 0 ? '+' : '' }}{{ number_format($utrDiff, 2) }})</span>
                                    @endif
                                </div>
                                <div class="rating-usta">USTA: {{ $teamUsta ? number_format($teamUsta, 2) : '-' }}
                                    @if($ustaDiff !== null)
                                        <span class="{{ $ustaDiff >= 0 ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold' }}">({{ $ustaDiff >= 0 ? '+' : '' }}{{ number_format($ustaDiff, 2) }})</span>
                                    @endif
                                </div>
                            </a>
                        @else
                            <span class="text-gray-400">-</span>
                        @endif
                    </div>

                    <!-- Singles #2 -->
                    <div class="bg-gray-50 rounded p-2">
                        <div class="font-semibold text-gray-600 mb-1">Singles #2</div>
                        @if(isset($teamCourtStats['singles_2']) && ($teamCourtStats['singles_2']['avg_usta'] || $teamCourtStats['singles_2']['avg_utr']))
                            @php
                                $leagueAvgUtr = collect($courtStats)->where('court_type', 'singles')->where('court_number', 2)->first()['avg_utr_singles'] ?? null;
                                $leagueAvgUsta = collect($courtStats)->where('court_type', 'singles')->where('court_number', 2)->first()['avg_usta_dynamic'] ?? null;
                                $teamUtr = $teamCourtStats['singles_2']['avg_utr'];
                                $teamUsta = $teamCourtStats['singles_2']['avg_usta'];
                                $utrDiff = $teamUtr && $leagueAvgUtr ? $teamUtr - $leagueAvgUtr : null;
                                $ustaDiff = $teamUsta && $leagueAvgUsta ? $teamUsta - $leagueAvgUsta : null;
                            @endphp
                            <a href="{{ route('leagues.courtResults', [$league->id, 'singles', 2]) }}{{ $teamFilter }}" class="block text-gray-700 hover:text-blue-600">
                                <div class="rating-utr">UTR: {{ $teamUtr ? number_format($teamUtr, 2) : '-' }}
                                    @if($utrDiff !== null)
                                        <span class="{{ $utrDiff >= 0 ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold' }}">({{ $utrDiff >= 0 ? '+' : '' }}{{ number_format($utrDiff, 2) }})</span>
                                    @endif
                                </div>
                                <div class="rating-usta">USTA: {{ $teamUsta ? number_format($teamUsta, 2) : '-' }}
                                    @if($ustaDiff !== null)
                                        <span class="{{ $ustaDiff >= 0 ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold' }}">({{ $ustaDiff >= 0 ? '+' : '' }}{{ number_format($ustaDiff, 2) }})</span>
                                    @endif
                                </div>
                            </a>
                        @else
                            <span class="text-gray-400">-</span>
                        @endif
                    </div>

                    <!-- Doubles #1 -->
                    <div class="bg-gray-50 rounded p-2">
                        <div class="font-semibold text-gray-600 mb-1">Doubles #1</div>
                        @if(isset($teamCourtStats['doubles_1']) && ($teamCourtStats['doubles_1']['avg_usta'] || $teamCourtStats['doubles_1']['avg_utr']))
                            @php
                                $leagueAvgUtr = collect($courtStats)->where('court_type', 'doubles')->where('court_number', 1)->first()['avg_utr_doubles'] ?? null;
                                $leagueAvgUsta = collect($courtStats)->where('court_type', 'doubles')->where('court_number', 1)->first()['avg_usta_dynamic'] ?? null;
                                $teamUtr = $teamCourtStats['doubles_1']['avg_utr'];
                                $teamUsta = $teamCourtStats['doubles_1']['avg_usta'];
                                $utrDiff = $teamUtr && $leagueAvgUtr ? $teamUtr - $leagueAvgUtr : null;
                                $ustaDiff = $teamUsta && $leagueAvgUsta ? $teamUsta - $leagueAvgUsta : null;
                            @endphp
                            <a href="{{ route('leagues.courtResults', [$league->id, 'doubles', 1]) }}{{ $teamFilter }}" class="block text-gray-700 hover:text-blue-600">
                                <div class="rating-utr">UTR: {{ $teamUtr ? number_format($teamUtr, 2) : '-' }}
                                    @if($utrDiff !== null)
                                        <span class="{{ $utrDiff >= 0 ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold' }}">({{ $utrDiff >= 0 ? '+' : '' }}{{ number_format($utrDiff, 2) }})</span>
                                    @endif
                                </div>
                                <div class="rating-usta">USTA: {{ $teamUsta ? number_format($teamUsta, 2) : '-' }}
                                    @if($ustaDiff !== null)
                                        <span class="{{ $ustaDiff >= 0 ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold' }}">({{ $ustaDiff >= 0 ? '+' : '' }}{{ number_format($ustaDiff, 2) }})</span>
                                    @endif
                                </div>
                            </a>
                        @else
                            <span class="text-gray-400">-</span>
                        @endif
                    </div>

                    <!-- Doubles #2 -->
                    <div class="bg-gray-50 rounded p-2">
                        <div class="font-semibold text-gray-600 mb-1">Doubles #2</div>
                        @if(isset($teamCourtStats['doubles_2']) && ($teamCourtStats['doubles_2']['avg_usta'] || $teamCourtStats['doubles_2']['avg_utr']))
                            @php
                                $leagueAvgUtr = collect($courtStats)->where('court_type', 'doubles')->where('court_number', 2)->first()['avg_utr_doubles'] ?? null;
                                $leagueAvgUsta = collect($courtStats)->where('court_type', 'doubles')->where('court_number', 2)->first()['avg_usta_dynamic'] ?? null;
                                $teamUtr = $teamCourtStats['doubles_2']['avg_utr'];
                                $teamUsta = $teamCourtStats['doubles_2']['avg_usta'];
                                $utrDiff = $teamUtr && $leagueAvgUtr ? $teamUtr - $leagueAvgUtr : null;
                                $ustaDiff = $teamUsta && $leagueAvgUsta ? $teamUsta - $leagueAvgUsta : null;
                            @endphp
                            <a href="{{ route('leagues.courtResults', [$league->id, 'doubles', 2]) }}{{ $teamFilter }}" class="block text-gray-700 hover:text-blue-600">
                                <div class="rating-utr">UTR: {{ $teamUtr ? number_format($teamUtr, 2) : '-' }}
                                    @if($utrDiff !== null)
                                        <span class="{{ $utrDiff >= 0 ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold' }}">({{ $utrDiff >= 0 ? '+' : '' }}{{ number_format($utrDiff, 2) }})</span>
                                    @endif
                                </div>
                                <div class="rating-usta">USTA: {{ $teamUsta ? number_format($teamUsta, 2) : '-' }}
                                    @if($ustaDiff !== null)
                                        <span class="{{ $ustaDiff >= 0 ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold' }}">({{ $ustaDiff >= 0 ? '+' : '' }}{{ number_format($ustaDiff, 2) }})</span>
                                    @endif
                                </div>
                            </a>
                        @else
                            <span class="text-gray-400">-</span>
                        @endif
                    </div>

                    <!-- Doubles #3 -->
                    <div class="bg-gray-50 rounded p-2">
                        <div class="font-semibold text-gray-600 mb-1">Doubles #3</div>
                        @if(isset($teamCourtStats['doubles_3']) && ($teamCourtStats['doubles_3']['avg_usta'] || $teamCourtStats['doubles_3']['avg_utr']))
                            @php
                                $leagueAvgUtr = collect($courtStats)->where('court_type', 'doubles')->where('court_number', 3)->first()['avg_utr_doubles'] ?? null;
                                $leagueAvgUsta = collect($courtStats)->where('court_type', 'doubles')->where('court_number', 3)->first()['avg_usta_dynamic'] ?? null;
                                $teamUtr = $teamCourtStats['doubles_3']['avg_utr'];
                                $teamUsta = $teamCourtStats['doubles_3']['avg_usta'];
                                $utrDiff = $teamUtr && $leagueAvgUtr ? $teamUtr - $leagueAvgUtr : null;
                                $ustaDiff = $teamUsta && $leagueAvgUsta ? $teamUsta - $leagueAvgUsta : null;
                            @endphp
                            <a href="{{ route('leagues.courtResults', [$league->id, 'doubles', 3]) }}{{ $teamFilter }}" class="block text-gray-700 hover:text-blue-600">
                                <div class="rating-utr">UTR: {{ $teamUtr ? number_format($teamUtr, 2) : '-' }}
                                    @if($utrDiff !== null)
                                        <span class="{{ $utrDiff >= 0 ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold' }}">({{ $utrDiff >= 0 ? '+' : '' }}{{ number_format($utrDiff, 2) }})</span>
                                    @endif
                                </div>
                                <div class="rating-usta">USTA: {{ $teamUsta ? number_format($teamUsta, 2) : '-' }}
                                    @if($ustaDiff !== null)
                                        <span class="{{ $ustaDiff >= 0 ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold' }}">({{ $ustaDiff >= 0 ? '+' : '' }}{{ number_format($ustaDiff, 2) }})</span>
                                    @endif
                                </div>
                            </a>
                        @else
                            <span class="text-gray-400">-</span>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-lg shadow p-6 text-center text-gray-500">
                No teams in this league yet. Click "Add Teams" to get started.
            </div>
        @endforelse
    </div>

    <!-- Info box - Desktop only -->
    <div class="hidden md:block bg-white rounded-lg shadow mb-6">
        <div class="bg-blue-50 border-l-4 border-blue-400 p-4 mt-8 mx-4 mb-4">
            <p class="text-sm text-gray-700">
                <span class="font-semibold">Team Comparison:</span> Each team's average rating by court position is shown, with differences from the league average in parentheses.
                <span class="text-green-600 font-semibold">Green (+)</span> means above league average,
                <span class="text-red-600 font-semibold">Red (-)</span> means below league average.
                Hover over any cell to see the league average for that position.
            </p>
            <div class="mt-3">@include('partials.rating-toggle')</div>
        </div>
        <table class="w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Team Name</th>
                    <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600 uppercase">
                        <a href="{{ route('leagues.courtResults', [$league->id, 'singles', 1]) }}" class="hover:text-blue-600 hover:underline">Singles #1</a>
                    </th>
                    <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600 uppercase">
                        <a href="{{ route('leagues.courtResults', [$league->id, 'singles', 2]) }}" class="hover:text-blue-600 hover:underline">Singles #2</a>
                    </th>
                    <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600 uppercase">
                        <a href="{{ route('leagues.courtResults', [$league->id, 'doubles', 1]) }}" class="hover:text-blue-600 hover:underline">Doubles #1</a>
                    </th>
                    <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600 uppercase">
                        <a href="{{ route('leagues.courtResults', [$league->id, 'doubles', 2]) }}" class="hover:text-blue-600 hover:underline">Doubles #2</a>
                    </th>
                    <th class="px-4 py-2 text-center text-xs font-semibold text-gray-600 uppercase">
                        <a href="{{ route('leagues.courtResults', [$league->id, 'doubles', 3]) }}" class="hover:text-blue-600 hover:underline">Doubles #3</a>
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($league->teams as $team)
                    @php
                        $teamFilter = '?' . http_build_query(['teams' => [$team->id]]);
                        // Calculate court stats for this team
                        $teamCourtStats = [];

                        // Get all matches for this team
                        $teamMatchIds = \App\Models\TennisMatch::where(function($query) use ($team) {
                            $query->where('home_team_id', $team->id)
                                  ->orWhere('away_team_id', $team->id);
                        })->pluck('id');

                        // Get all courts for these matches
                        $teamCourts = \App\Models\Court::whereIn('tennis_match_id', $teamMatchIds)
                            ->with('courtPlayers')
                            ->get();

                        // Group courts by type and number
                        $courtGroups = $teamCourts->groupBy(function($court) {
                            return $court->court_type . '_' . $court->court_number;
                        });

                        foreach ($courtGroups as $key => $courts) {
                            list($courtType, $courtNumber) = explode('_', $key);

                            // Get all court players for this group (only for this team)
                            $allCourtPlayers = $courts->reject->is_default->flatMap(function($court) use ($team) {
                                return $court->courtPlayers->where('team_id', $team->id);
                            });

                            // Calculate averages based on court type
                            if ($courtType === 'singles') {
                                $avgUtr = $allCourtPlayers->filter(fn($cp) => \App\Models\CourtPlayer::isUsableUtr($cp->utr_singles_rating))->avg('utr_singles_rating');
                            } else {
                                $avgUtr = $allCourtPlayers->filter(fn($cp) => \App\Models\CourtPlayer::isUsableUtr($cp->utr_doubles_rating))->avg('utr_doubles_rating');
                            }

                            $avgUsta = $allCourtPlayers->where('usta_dynamic_rating', '>', 0)->avg('usta_dynamic_rating');

                            $teamCourtStats[$key] = [
                                'avg_utr' => $avgUtr,
                                'avg_usta' => $avgUsta,
                            ];
                        }
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2 text-sm text-gray-700">
                            <a href="{{ route('teams.show', $team->id) }}" class="text-blue-600 hover:underline">
                                {{ $team->name }}
                            </a>
                            @php
                                $teamPlayersWithoutUtrId = $team->players->whereNull('utr_id')->count();
                            @endphp
                            @if($teamPlayersWithoutUtrId > 0)
                                <form method="POST" action="{{ route('leagues.findMissingUtrIdsForTeam', [$league->id, $team->id]) }}" style="display:inline;" class="ml-2">
                                    @csrf
                                    <button type="submit" class="text-blue-600 hover:text-blue-800 text-xs cursor-pointer" title="Find UTR IDs for {{ $teamPlayersWithoutUtrId }} player(s) without UTR IDs">
                                        🔍 Find UTR IDs ({{ $teamPlayersWithoutUtrId }})
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td class="px-4 py-2 text-sm text-center text-gray-700">
                            @if(isset($teamCourtStats['singles_1']) && ($teamCourtStats['singles_1']['avg_usta'] || $teamCourtStats['singles_1']['avg_utr']))
                                @php
                                    $leagueAvgUtr = collect($courtStats)->where('court_type', 'singles')->where('court_number', 1)->first()['avg_utr_singles'] ?? null;
                                    $leagueAvgUsta = collect($courtStats)->where('court_type', 'singles')->where('court_number', 1)->first()['avg_usta_dynamic'] ?? null;
                                    $teamUtr = $teamCourtStats['singles_1']['avg_utr'];
                                    $teamUsta = $teamCourtStats['singles_1']['avg_usta'];
                                    $utrColor = $teamUtr && $leagueAvgUtr ? ($teamUtr >= $leagueAvgUtr ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold') : '';
                                    $ustaColor = $teamUsta && $leagueAvgUsta ? ($teamUsta >= $leagueAvgUsta ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold') : '';
                                    $utrDiff = $teamUtr && $leagueAvgUtr ? $teamUtr - $leagueAvgUtr : null;
                                    $ustaDiff = $teamUsta && $leagueAvgUsta ? $teamUsta - $leagueAvgUsta : null;
                                @endphp
                                <a href="{{ route('leagues.courtResults', [$league->id, 'singles', 1]) }}{{ $teamFilter }}" class="block relative group text-xs">
                                    <div class="rating-utr {{ $utrColor }}">
                                        UTR: {{ $teamUtr ? number_format($teamUtr, 2) : '-' }}
                                        @if($utrDiff !== null)
                                            <span class="{{ $utrDiff >= 0 ? 'text-green-600' : 'text-red-600' }}">({{ $utrDiff >= 0 ? '+' : '' }}{{ number_format($utrDiff, 2) }})</span>
                                        @endif
                                    </div>
                                    <div class="rating-usta {{ $ustaColor }}">
                                        USTA: {{ $teamUsta ? number_format($teamUsta, 2) : '-' }}
                                        @if($ustaDiff !== null)
                                            <span class="{{ $ustaDiff >= 0 ? 'text-green-600' : 'text-red-600' }}">({{ $ustaDiff >= 0 ? '+' : '' }}{{ number_format($ustaDiff, 2) }})</span>
                                        @endif
                                    </div>
                                    <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2 hidden group-hover:block bg-gray-800 text-white text-xs rounded py-2 px-3 whitespace-nowrap z-50">
                                        <div class="font-semibold mb-1">League Average - Singles #1</div>
                                        <div class="rating-utr">UTR: {{ $leagueAvgUtr ? number_format($leagueAvgUtr, 2) : 'N/A' }}</div>
                                        <div class="rating-usta">USTA: {{ $leagueAvgUsta ? number_format($leagueAvgUsta, 2) : 'N/A' }}</div>
                                    </div>
                                </a>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-2 text-sm text-center text-gray-700">
                            @if(isset($teamCourtStats['singles_2']) && ($teamCourtStats['singles_2']['avg_usta'] || $teamCourtStats['singles_2']['avg_utr']))
                                @php
                                    $leagueAvgUtr = collect($courtStats)->where('court_type', 'singles')->where('court_number', 2)->first()['avg_utr_singles'] ?? null;
                                    $leagueAvgUsta = collect($courtStats)->where('court_type', 'singles')->where('court_number', 2)->first()['avg_usta_dynamic'] ?? null;
                                    $teamUtr = $teamCourtStats['singles_2']['avg_utr'];
                                    $teamUsta = $teamCourtStats['singles_2']['avg_usta'];
                                    $utrColor = $teamUtr && $leagueAvgUtr ? ($teamUtr >= $leagueAvgUtr ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold') : '';
                                    $ustaColor = $teamUsta && $leagueAvgUsta ? ($teamUsta >= $leagueAvgUsta ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold') : '';
                                    $utrDiff = $teamUtr && $leagueAvgUtr ? $teamUtr - $leagueAvgUtr : null;
                                    $ustaDiff = $teamUsta && $leagueAvgUsta ? $teamUsta - $leagueAvgUsta : null;
                                @endphp
                                <a href="{{ route('leagues.courtResults', [$league->id, 'singles', 2]) }}{{ $teamFilter }}" class="block relative group text-xs">
                                    <div class="rating-utr {{ $utrColor }}">
                                        UTR: {{ $teamUtr ? number_format($teamUtr, 2) : '-' }}
                                        @if($utrDiff !== null)
                                            <span class="{{ $utrDiff >= 0 ? 'text-green-600' : 'text-red-600' }}">({{ $utrDiff >= 0 ? '+' : '' }}{{ number_format($utrDiff, 2) }})</span>
                                        @endif
                                    </div>
                                    <div class="rating-usta {{ $ustaColor }}">
                                        USTA: {{ $teamUsta ? number_format($teamUsta, 2) : '-' }}
                                        @if($ustaDiff !== null)
                                            <span class="{{ $ustaDiff >= 0 ? 'text-green-600' : 'text-red-600' }}">({{ $ustaDiff >= 0 ? '+' : '' }}{{ number_format($ustaDiff, 2) }})</span>
                                        @endif
                                    </div>
                                    <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2 hidden group-hover:block bg-gray-800 text-white text-xs rounded py-2 px-3 whitespace-nowrap z-50">
                                        <div class="font-semibold mb-1">League Average - Singles #2</div>
                                        <div class="rating-utr">UTR: {{ $leagueAvgUtr ? number_format($leagueAvgUtr, 2) : 'N/A' }}</div>
                                        <div class="rating-usta">USTA: {{ $leagueAvgUsta ? number_format($leagueAvgUsta, 2) : 'N/A' }}</div>
                                    </div>
                                </a>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-2 text-sm text-center text-gray-700">
                            @if(isset($teamCourtStats['doubles_1']) && ($teamCourtStats['doubles_1']['avg_usta'] || $teamCourtStats['doubles_1']['avg_utr']))
                                @php
                                    $leagueAvgUtr = collect($courtStats)->where('court_type', 'doubles')->where('court_number', 1)->first()['avg_utr_doubles'] ?? null;
                                    $leagueAvgUsta = collect($courtStats)->where('court_type', 'doubles')->where('court_number', 1)->first()['avg_usta_dynamic'] ?? null;
                                    $teamUtr = $teamCourtStats['doubles_1']['avg_utr'];
                                    $teamUsta = $teamCourtStats['doubles_1']['avg_usta'];
                                    $utrColor = $teamUtr && $leagueAvgUtr ? ($teamUtr >= $leagueAvgUtr ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold') : '';
                                    $ustaColor = $teamUsta && $leagueAvgUsta ? ($teamUsta >= $leagueAvgUsta ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold') : '';
                                    $utrDiff = $teamUtr && $leagueAvgUtr ? $teamUtr - $leagueAvgUtr : null;
                                    $ustaDiff = $teamUsta && $leagueAvgUsta ? $teamUsta - $leagueAvgUsta : null;
                                @endphp
                                <a href="{{ route('leagues.courtResults', [$league->id, 'doubles', 1]) }}{{ $teamFilter }}" class="block relative group text-xs">
                                    <div class="rating-utr {{ $utrColor }}">
                                        UTR: {{ $teamUtr ? number_format($teamUtr, 2) : '-' }}
                                        @if($utrDiff !== null)
                                            <span class="{{ $utrDiff >= 0 ? 'text-green-600' : 'text-red-600' }}">({{ $utrDiff >= 0 ? '+' : '' }}{{ number_format($utrDiff, 2) }})</span>
                                        @endif
                                    </div>
                                    <div class="rating-usta {{ $ustaColor }}">
                                        USTA: {{ $teamUsta ? number_format($teamUsta, 2) : '-' }}
                                        @if($ustaDiff !== null)
                                            <span class="{{ $ustaDiff >= 0 ? 'text-green-600' : 'text-red-600' }}">({{ $ustaDiff >= 0 ? '+' : '' }}{{ number_format($ustaDiff, 2) }})</span>
                                        @endif
                                    </div>
                                    <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2 hidden group-hover:block bg-gray-800 text-white text-xs rounded py-2 px-3 whitespace-nowrap z-50">
                                        <div class="font-semibold mb-1">League Average - Doubles #1</div>
                                        <div class="rating-utr">UTR: {{ $leagueAvgUtr ? number_format($leagueAvgUtr, 2) : 'N/A' }}</div>
                                        <div class="rating-usta">USTA: {{ $leagueAvgUsta ? number_format($leagueAvgUsta, 2) : 'N/A' }}</div>
                                    </div>
                                </a>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-2 text-sm text-center text-gray-700">
                            @if(isset($teamCourtStats['doubles_2']) && ($teamCourtStats['doubles_2']['avg_usta'] || $teamCourtStats['doubles_2']['avg_utr']))
                                @php
                                    $leagueAvgUtr = collect($courtStats)->where('court_type', 'doubles')->where('court_number', 2)->first()['avg_utr_doubles'] ?? null;
                                    $leagueAvgUsta = collect($courtStats)->where('court_type', 'doubles')->where('court_number', 2)->first()['avg_usta_dynamic'] ?? null;
                                    $teamUtr = $teamCourtStats['doubles_2']['avg_utr'];
                                    $teamUsta = $teamCourtStats['doubles_2']['avg_usta'];
                                    $utrColor = $teamUtr && $leagueAvgUtr ? ($teamUtr >= $leagueAvgUtr ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold') : '';
                                    $ustaColor = $teamUsta && $leagueAvgUsta ? ($teamUsta >= $leagueAvgUsta ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold') : '';
                                    $utrDiff = $teamUtr && $leagueAvgUtr ? $teamUtr - $leagueAvgUtr : null;
                                    $ustaDiff = $teamUsta && $leagueAvgUsta ? $teamUsta - $leagueAvgUsta : null;
                                @endphp
                                <a href="{{ route('leagues.courtResults', [$league->id, 'doubles', 2]) }}{{ $teamFilter }}" class="block relative group text-xs">
                                    <div class="rating-utr {{ $utrColor }}">
                                        UTR: {{ $teamUtr ? number_format($teamUtr, 2) : '-' }}
                                        @if($utrDiff !== null)
                                            <span class="{{ $utrDiff >= 0 ? 'text-green-600' : 'text-red-600' }}">({{ $utrDiff >= 0 ? '+' : '' }}{{ number_format($utrDiff, 2) }})</span>
                                        @endif
                                    </div>
                                    <div class="rating-usta {{ $ustaColor }}">
                                        USTA: {{ $teamUsta ? number_format($teamUsta, 2) : '-' }}
                                        @if($ustaDiff !== null)
                                            <span class="{{ $ustaDiff >= 0 ? 'text-green-600' : 'text-red-600' }}">({{ $ustaDiff >= 0 ? '+' : '' }}{{ number_format($ustaDiff, 2) }})</span>
                                        @endif
                                    </div>
                                    <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2 hidden group-hover:block bg-gray-800 text-white text-xs rounded py-2 px-3 whitespace-nowrap z-50">
                                        <div class="font-semibold mb-1">League Average - Doubles #2</div>
                                        <div class="rating-utr">UTR: {{ $leagueAvgUtr ? number_format($leagueAvgUtr, 2) : 'N/A' }}</div>
                                        <div class="rating-usta">USTA: {{ $leagueAvgUsta ? number_format($leagueAvgUsta, 2) : 'N/A' }}</div>
                                    </div>
                                </a>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-2 text-sm text-center text-gray-700">
                            @if(isset($teamCourtStats['doubles_3']) && ($teamCourtStats['doubles_3']['avg_usta'] || $teamCourtStats['doubles_3']['avg_utr']))
                                @php
                                    $leagueAvgUtr = collect($courtStats)->where('court_type', 'doubles')->where('court_number', 3)->first()['avg_utr_doubles'] ?? null;
                                    $leagueAvgUsta = collect($courtStats)->where('court_type', 'doubles')->where('court_number', 3)->first()['avg_usta_dynamic'] ?? null;
                                    $teamUtr = $teamCourtStats['doubles_3']['avg_utr'];
                                    $teamUsta = $teamCourtStats['doubles_3']['avg_usta'];
                                    $utrColor = $teamUtr && $leagueAvgUtr ? ($teamUtr >= $leagueAvgUtr ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold') : '';
                                    $ustaColor = $teamUsta && $leagueAvgUsta ? ($teamUsta >= $leagueAvgUsta ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold') : '';
                                    $utrDiff = $teamUtr && $leagueAvgUtr ? $teamUtr - $leagueAvgUtr : null;
                                    $ustaDiff = $teamUsta && $leagueAvgUsta ? $teamUsta - $leagueAvgUsta : null;
                                @endphp
                                <a href="{{ route('leagues.courtResults', [$league->id, 'doubles', 3]) }}{{ $teamFilter }}" class="block relative group text-xs">
                                    <div class="rating-utr {{ $utrColor }}">
                                        UTR: {{ $teamUtr ? number_format($teamUtr, 2) : '-' }}
                                        @if($utrDiff !== null)
                                            <span class="{{ $utrDiff >= 0 ? 'text-green-600' : 'text-red-600' }}">({{ $utrDiff >= 0 ? '+' : '' }}{{ number_format($utrDiff, 2) }})</span>
                                        @endif
                                    </div>
                                    <div class="rating-usta {{ $ustaColor }}">
                                        USTA: {{ $teamUsta ? number_format($teamUsta, 2) : '-' }}
                                        @if($ustaDiff !== null)
                                            <span class="{{ $ustaDiff >= 0 ? 'text-green-600' : 'text-red-600' }}">({{ $ustaDiff >= 0 ? '+' : '' }}{{ number_format($ustaDiff, 2) }})</span>
                                        @endif
                                    </div>
                                    <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2 hidden group-hover:block bg-gray-800 text-white text-xs rounded py-2 px-3 whitespace-nowrap z-50">
                                        <div class="font-semibold mb-1">League Average - Doubles #3</div>
                                        <div class="rating-utr">UTR: {{ $leagueAvgUtr ? number_format($leagueAvgUtr, 2) : 'N/A' }}</div>
                                        <div class="rating-usta">USTA: {{ $leagueAvgUsta ? number_format($leagueAvgUsta, 2) : 'N/A' }}</div>
                                    </div>
                                </a>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                            No teams in this league yet. Click "Add Teams" to get started.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Players Table -->
    @if($players->count() > 0)
        @php
            $playersWithUtr = $players->filter(fn($p) => $p->utr_id !== null)->count();
        @endphp

        <!-- Singles Lineup Comparison -->
        @if($leagueLineupData && count($leagueLineupData) > 0)
            <div class="hidden md:block bg-white rounded-lg shadow-lg overflow-hidden mb-6">
                <div class="bg-gray-50 border-b border-gray-200 px-6 py-3 flex justify-between items-center">
                    <h2 class="text-lg font-semibold text-gray-800">Singles Lineup vs League</h2>
                    <div class="flex items-center space-x-4">
                        <label class="flex items-center space-x-2 text-sm cursor-pointer">
                            <input type="checkbox" id="leagueVerifiedOnlyFilter" class="rounded text-blue-600 focus:ring-blue-500">
                            <span class="font-semibold text-green-600">✓ Verified UTR Only</span>
                        </label>
                        <div class="flex space-x-2">
                            <button id="toggleLeagueUTR" class="px-4 py-2 bg-blue-500 text-white rounded text-sm font-semibold">
                                UTR
                            </button>
                            <button id="toggleLeagueUSTA" class="px-4 py-2 bg-gray-300 text-gray-700 rounded text-sm font-semibold">
                                USTA
                            </button>
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <div id="leagueLineupChart" class="mt-4 overflow-x-auto">
                        <!-- Chart will be rendered here -->
                    </div>
                </div>
            </div>
        @endif

        <!-- Doubles Lineup Comparison -->
        @if($leagueDoublesLineupData && count($leagueDoublesLineupData) > 0)
            <div class="hidden md:block bg-white rounded-lg shadow-lg overflow-hidden mb-6">
                <div class="bg-gray-50 border-b border-gray-200 px-3 sm:px-6 py-3">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-2 sm:mb-0">Doubles Lineup vs League (Top 8)</h2>
                    <div class="flex flex-wrap items-center gap-2 sm:gap-4">
                        <label class="flex items-center space-x-2 text-xs sm:text-sm cursor-pointer">
                            <input type="checkbox" id="leagueDoublesVerifiedOnlyFilter" class="rounded text-blue-600 focus:ring-blue-500">
                            <span class="font-semibold text-green-600">✓ Verified</span>
                        </label>
                        <div class="flex gap-2">
                            <button id="toggleLeagueDoublesUTR" class="px-3 sm:px-4 py-1.5 sm:py-2 bg-blue-500 text-white rounded text-xs sm:text-sm font-semibold">
                                UTR
                            </button>
                            <button id="toggleLeagueDoublesUSTA" class="px-3 sm:px-4 py-1.5 sm:py-2 bg-gray-300 text-gray-700 rounded text-xs sm:text-sm font-semibold">
                                USTA
                            </button>
                        </div>
                    </div>
                </div>

                <div class="p-3 sm:p-6">
                    <div id="leagueDoublesLineupChart" class="mt-2 sm:mt-4 overflow-x-auto">
                        <!-- Chart will be rendered here -->
                    </div>
                </div>
            </div>
        @endif

        <div id="players" class="relative -top-20 invisible h-0"></div>
        <div class="mb-4 flex justify-between items-center">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">
                    <span id="filterStatus">All Players in League</span>
                </h2>
                <div class="text-sm text-gray-600 mt-1">
                    <strong id="visiblePlayersCount">{{ $players->count() }}</strong> <span id="playersLabel">players</span>
                    <span id="totalPlayersText"></span>
                    across <strong id="visibleTeamsCount">{{ $league->teams->count() }}</strong> <span id="teamsLabel">teams</span>
                    <span id="totalTeamsText"></span>
                    <span id="utrText">
                        @if($playersWithUtr > 0)
                            | <strong id="visibleUtrCount">{{ $playersWithUtr }}</strong> with UTR IDs <span id="totalUtrText"></span>
                        @else
                            | <span class="text-orange-600 font-semibold">No players with UTR IDs</span>
                        @endif
                    </span>
                </div>
            </div>
            <div class="flex items-center space-x-2 flex-wrap gap-2">
                @env('local')
                    @php
                        $teamsWithTennisRecord = $league->teams()->whereNotNull('tennis_record_link')->count();
                    @endphp
                    @if($teamsWithTennisRecord > 0)
                        <form id="syncTeamsForm" method="POST" action="{{ route('leagues.syncAllTeams', $league->id) }}" style="display:inline;">
                            @csrf
                            <input type="hidden" id="syncTeamIds" name="team_ids" value="">
                            <button type="submit" id="syncTeamsButton" class="bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-4 rounded cursor-pointer" title="Sync filtered teams from Tennis Record">
                                🎾 Sync Teams (<span id="syncTeamsCount">{{ $teamsWithTennisRecord }}</span>)
                            </button>
                        </form>
                    @else
                        <button type="button" disabled class="bg-gray-400 text-white font-semibold py-2 px-4 rounded cursor-not-allowed" title="No teams with Tennis Record links found in this league">
                            🎾 Sync Teams (0)
                        </button>
                    @endif
                @endenv
                @env('local')
                    @if($playersWithUtr > 0)
                        <form id="updateUtrForm" method="POST" action="{{ route('leagues.updateUtr', $league->id) }}" style="display:inline;">
                            @csrf
                            <input type="hidden" id="updateUtrTeamIds" name="team_ids" value="">
                            <button type="submit" id="updateUtrButton" class="bg-purple-500 hover:bg-purple-600 text-white font-semibold py-2 px-4 rounded cursor-pointer" title="Update UTR ratings for filtered teams">
                                🔄 Update UTRs (<span id="updateUtrCount">{{ $playersWithUtr }}</span>)
                            </button>
                        </form>
                    @else
                        <button type="button" disabled class="bg-gray-400 text-white font-semibold py-2 px-4 rounded cursor-not-allowed" title="No players with UTR IDs found in this league">
                            🔄 Update UTRs (0)
                        </button>
                    @endif
                @endenv
                @env('local')
                    @php
                        $playersWithTennisRecord = $players->filter(fn($p) => $p->tennis_record_link !== null)->count();
                    @endphp
                    @if($playersWithTennisRecord > 0)
                        <form id="syncTrProfilesForm" method="POST" action="{{ route('leagues.syncTrProfiles', $league->id) }}" style="display:inline;">
                            @csrf
                            <input type="hidden" id="syncTrProfilesTeamIds" name="team_ids" value="">
                            <button type="submit" id="syncTrProfilesButton" class="bg-orange-500 hover:bg-orange-600 text-white font-semibold py-2 px-4 rounded cursor-pointer" title="Sync USTA ratings from Tennis Record player profiles">
                                📋 Sync TR Profiles (<span id="syncTrProfilesCount">{{ $playersWithTennisRecord }}</span>)
                            </button>
                        </form>
                    @else
                        <button type="button" disabled class="bg-gray-400 text-white font-semibold py-2 px-4 rounded cursor-not-allowed" title="No players with Tennis Record links found">
                            📋 Sync TR Profiles (0)
                        </button>
                    @endif
                @endenv

                <input
                    id="playerSearch"
                    type="text"
                    placeholder="Search by name…"
                    class="hidden md:block border rounded px-3 py-2 w-64"
                    value="{{ request('search', '') }}"
                />
                <button
                    id="clearFilters"
                    type="button"
                    class="hidden md:block invisible bg-gray-300 hover:bg-gray-400 text-gray-700 font-semibold py-2 px-3 rounded cursor-pointer"
                >
                    ✖ Clear All Filters
                </button>
            </div>
        </div>

        <!-- Mobile Filter UI -->
        <div class="md:hidden mb-4 space-y-3 px-2">


            <!-- Search -->
            <div class="flex items-center gap-2 text-sm">
                <span class="text-gray-600 font-medium">Search:</span>
                <input
                    id="playerSearchMobile"
                    type="text"
                    placeholder="Search by name…"
                    class="flex-1 border rounded px-3 py-2 text-sm"
                    value="{{ request('search', '') }}"
                />
            </div>

            <!-- Filter Icons -->
            <div class="flex items-center gap-3 text-sm">
                <span class="text-gray-600 font-medium">Filters:</span>
                @if(!$league->is_combo)
                    <button id="filterPromotedMobile" class="cursor-pointer text-2xl {{ request('promoted') ? '' : 'grayscale opacity-50' }}" title="Filter promoted players">🏅</button>
                    <button id="filterPlayingUpMobile" class="cursor-pointer text-2xl {{ request('playing_up') ? '' : 'grayscale opacity-50' }}" title="Filter players playing up">⚔️</button>
                @endif
                <button id="filterSinglesReliableMobile" class="cursor-pointer text-xl font-bold {{ request('singles_verified') ? 'text-green-600' : 'text-gray-400' }}" title="Filter verified singles ratings">S✓</button>
                <button id="filterDoublesReliableMobile" class="cursor-pointer text-xl font-bold {{ request('doubles_verified') ? 'text-green-600' : 'text-gray-400' }}" title="Filter verified doubles ratings">D✓</button>
            </div>

            <!-- Sort Controls -->
            <div class="flex items-center gap-2 text-sm">
                <span class="text-gray-600 font-medium">Sort:</span>
                <select id="mobileSortField" class="flex-1 border rounded px-2 py-2 text-sm">
                    <option value="first_name" {{ $sortField === 'first_name' ? 'selected' : '' }}>Name</option>
                    <option value="team_name" {{ $sortField === 'team_name' ? 'selected' : '' }}>Team</option>
                    <option value="utr_singles_rating" {{ $sortField === 'utr_singles_rating' ? 'selected' : '' }}>UTR Singles</option>
                    <option value="utr_doubles_rating" {{ $sortField === 'utr_doubles_rating' ? 'selected' : '' }}>UTR Doubles</option>
                    <option value="USTA_dynamic_rating" {{ $sortField === 'USTA_dynamic_rating' ? 'selected' : '' }}>USTA Rating</option>
                </select>
                <button id="mobileSortDirection" class="border rounded px-3 py-2 text-sm bg-gray-100" data-direction="{{ $sortDirection }}">
                    {{ $sortDirection === 'asc' ? '↑' : '↓' }}
                </button>
            </div>

            <!-- Clear Filters Button -->
            <div>
                <button
                    id="clearFiltersMobile"
                    type="button"
                    class="invisible w-full bg-gray-300 hover:bg-gray-400 text-gray-700 font-semibold py-2 px-3 rounded cursor-pointer text-sm"
                >
                    ✖ Clear All Filters
                </button>
            </div>
        </div>

        <!-- Desktop Table View -->
        <div class="hidden md:block bg-white rounded-lg shadow">
            <table id="playersTable" class="w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Rank</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">
                            <div class="flex items-center gap-2">
                                @if(!$league->is_combo)
                                    <span id="filterPromoted" class="cursor-pointer text-lg {{ request('promoted') ? '' : 'grayscale opacity-50' }}" title="Filter promoted players">🏅</span>
                                    <span id="filterPlayingUp" class="cursor-pointer text-lg {{ request('playing_up') ? '' : 'grayscale opacity-50' }}" title="Filter players playing up">⚔️</span>
                                @endif
                                <a href="{{ route('leagues.show', array_merge(['league' => $league->id, 'sort' => 'first_name', 'direction' => ($sortField === 'first_name' && $sortDirection === 'desc') ? 'asc' : 'desc'], request()->only(['teams', 'search', 'singles_verified', 'doubles_verified', 'promoted', 'playing_up']))) }}" class="hover:text-gray-900">
                                    Name
                                    @if($sortField === 'first_name' || $sortField === 'last_name')
                                        <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                    @endif
                                </a>
                            </div>
                        </th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">
                            <a href="{{ route('leagues.show', array_merge(['league' => $league->id, 'sort' => 'team_name', 'direction' => ($sortField === 'team_name' && $sortDirection === 'desc') ? 'asc' : 'desc'], request()->only(['teams', 'search', 'singles_verified', 'doubles_verified', 'promoted', 'playing_up']))) }}" class="hover:text-gray-900">
                                Team
                                @if($sortField === 'team_name')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </a>
                        </th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">
                            <div class="flex items-center gap-2">
                                <span id="filterSinglesReliable" class="cursor-pointer text-lg font-bold {{ request('singles_verified') ? 'text-green-600' : 'text-gray-400' }}" title="Filter verified ratings">✓</span>
                                <a href="{{ route('leagues.show', array_merge(['league' => $league->id, 'sort' => 'utr_singles_rating', 'direction' => ($sortField === 'utr_singles_rating' && $sortDirection === 'desc') ? 'asc' : 'desc'], request()->only(['teams', 'search', 'singles_verified', 'doubles_verified', 'promoted', 'playing_up']))) }}" class="hover:text-gray-900">
                                    UTR Singles
                                    @if($sortField === 'utr_singles_rating')
                                        <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                    @endif
                                </a>
                            </div>
                        </th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">
                            <div class="flex items-center gap-2">
                                <span id="filterDoublesReliable" class="cursor-pointer text-lg font-bold {{ request('doubles_verified') ? 'text-green-600' : 'text-gray-400' }}" title="Filter verified ratings">✓</span>
                                <a href="{{ route('leagues.show', array_merge(['league' => $league->id, 'sort' => 'utr_doubles_rating', 'direction' => ($sortField === 'utr_doubles_rating' && $sortDirection === 'desc') ? 'asc' : 'desc'], request()->only(['teams', 'search', 'singles_verified', 'doubles_verified', 'promoted', 'playing_up']))) }}" class="hover:text-gray-900">
                                    UTR Doubles
                                    @if($sortField === 'utr_doubles_rating')
                                        <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                    @endif
                                </a>
                            </div>
                        </th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">
                            <a href="{{ route('leagues.show', array_merge(['league' => $league->id, 'sort' => 'USTA_dynamic_rating', 'direction' => ($sortField === 'USTA_dynamic_rating' && $sortDirection === 'desc') ? 'asc' : 'desc'], request()->only(['teams', 'search', 'singles_verified', 'doubles_verified', 'promoted', 'playing_up']))) }}" class="hover:text-gray-900">
                                USTA Dynamic
                                @if($sortField === 'USTA_dynamic_rating')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </a>
                        </th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Singles</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Doubles</th>
                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Player Links</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @php
                        $rank = 1;
                    @endphp
                    @foreach ($sortDirection === 'asc' ? $players->sortBy($sortField) : $players->sortByDesc($sortField) as $player)
                        @php
                            $isPromoted = $league->NTRP_rating && $player->USTA_rating && $player->USTA_rating > $league->NTRP_rating;
                            $isPlayingUp = $league->NTRP_rating && $player->USTA_rating && $player->USTA_rating < $league->NTRP_rating;
                        @endphp
                        <tr ondblclick="window.location='{{ route('players.edit', $player->id) }}?return_url={{ urlencode(route('leagues.show', $league->id)) }}'" class="hover:bg-gray-50 cursor-pointer" data-name="{{ strtolower($player->first_name . ' ' . $player->last_name . ' ' . $player->team_name) }}" data-team-id="{{ $player->team_id }}" data-has-utr="{{ $player->utr_id ? '1' : '0' }}" data-has-tr="{{ $player->tennis_record_link ? '1' : '0' }}" data-singles-reliable="{{ $player->utr_singles_reliable ? '1' : '0' }}" data-doubles-reliable="{{ $player->utr_doubles_reliable ? '1' : '0' }}" data-promoted="{{ $isPromoted ? '1' : '0' }}" data-playing-up="{{ $isPlayingUp ? '1' : '0' }}">
                            <td class="px-4 py-2 text-sm text-gray-700 font-semibold">{{ $rank++ }}</td>
                            <td class="px-4 py-2 text-sm text-gray-700">
                                <a href="{{ route('players.show', $player->id) }}" class="text-blue-600 hover:underline font-semibold">
                                    {{ $player->first_name }} {{ $player->last_name }}
                                </a>
                                @if(!$league->is_combo)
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
                            <td class="px-4 py-2 text-sm text-gray-700">
                                <a href="{{ route('teams.show', $player->team_id) }}" class="text-blue-600 hover:underline">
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
                                            <!-- Tooltip -->
                                            <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2
                                                        opacity-0 group-hover:opacity-100 transition pointer-events-none
                                                        bg-gray-800 text-white text-xs rounded py-1 px-2
                                                        whitespace-nowrap z-50">
                                                Last updated: {{ $player->utr_singles_updated_at->format('M d, Y h:i A') }}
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
                                            <!-- Tooltip -->
                                            <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2
                                                        opacity-0 group-hover:opacity-100 transition pointer-events-none
                                                        bg-gray-800 text-white text-xs rounded py-1 px-2
                                                        whitespace-nowrap z-50">
                                                Last updated: {{ $player->utr_doubles_updated_at->format('M d, Y h:i A') }}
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
                                        @php
                                            $ratingClass = '';
                                            if (!$league->is_combo && $league->NTRP_rating) {
                                                if ($player->USTA_dynamic_rating >= $league->NTRP_rating) {
                                                    $ratingClass = 'text-green-600 font-semibold';
                                                } elseif ($league->NTRP_rating > 3.0 && $player->USTA_dynamic_rating <= $league->NTRP_rating - 0.5) {
                                                    $ratingClass = 'text-amber-600 font-semibold';
                                                }
                                            }
                                        @endphp
                                        <span class="{{ $ratingClass }}">{{ $player->USTA_dynamic_rating }}</span>
                                        @if($player->tennis_record_last_sync)
                                            <!-- Tooltip -->
                                            <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2
                                                        opacity-0 group-hover:opacity-100 transition pointer-events-none
                                                        bg-gray-800 text-white text-xs rounded py-1 px-2
                                                        whitespace-nowrap z-50">
                                                Last synced: {{ $player->tennis_record_last_sync->format('M d, Y h:i A') }}
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-4 py-2 text-sm text-gray-700 whitespace-nowrap">
                                @if($player->singles_wins + $player->singles_losses > 0)
                                    <a href="{{ route('players.show', $player->id) }}?court=singles&team={{ $player->team_id }}#match-history" class="hover:underline cursor-pointer"><span class="text-green-600 font-medium">{{ $player->singles_wins }}</span><span class="text-gray-400">-</span><span class="text-red-600 font-medium">{{ $player->singles_losses }}</span></a>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-2 text-sm text-gray-700 whitespace-nowrap">
                                @if($player->doubles_wins + $player->doubles_losses > 0)
                                    <a href="{{ route('players.show', $player->id) }}?court=doubles&team={{ $player->team_id }}#match-history" class="hover:underline cursor-pointer"><span class="text-green-600 font-medium">{{ $player->doubles_wins }}</span><span class="text-gray-400">-</span><span class="text-red-600 font-medium">{{ $player->doubles_losses }}</span></a>
                                @else
                                    <span class="text-gray-400">-</span>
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
                                                <!-- Tooltip -->
                                                <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2
                                                            opacity-0 group-hover:opacity-100 transition pointer-events-none
                                                            bg-gray-800 text-white text-xs rounded py-1 px-2
                                                            whitespace-nowrap z-50">
                                                    Updated: {{ $player->utr_singles_updated_at->format('M d, Y h:i A') }}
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
                                                <!-- Tooltip -->
                                                <div class="absolute left-1/2 -translate-x-1/2 bottom-full mb-2
                                                            opacity-0 group-hover:opacity-100 transition pointer-events-none
                                                            bg-gray-800 text-white text-xs rounded py-1 px-2
                                                            whitespace-nowrap z-50">
                                                    Last synced: {{ $player->tennis_record_last_sync->format('M d, Y h:i A') }}
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Mobile Card View -->
        <div id="playerCards" class="md:hidden space-y-4 px-2">
            @php
                $rank = 1;
            @endphp
            @foreach ($sortDirection === 'asc' ? $players->sortBy($sortField) : $players->sortByDesc($sortField) as $player)
                @php
                    $isPromoted = $league->NTRP_rating && $player->USTA_rating && $player->USTA_rating > $league->NTRP_rating;
                    $isPlayingUp = $league->NTRP_rating && $player->USTA_rating && $player->USTA_rating < $league->NTRP_rating;
                @endphp
                <div class="bg-white rounded-lg shadow p-4" data-name="{{ strtolower($player->first_name . ' ' . $player->last_name . ' ' . $player->team_name) }}" data-team-id="{{ $player->team_id }}" data-has-utr="{{ $player->utr_id ? '1' : '0' }}" data-has-tr="{{ $player->tennis_record_link ? '1' : '0' }}" data-singles-reliable="{{ $player->utr_singles_reliable ? '1' : '0' }}" data-doubles-reliable="{{ $player->utr_doubles_reliable ? '1' : '0' }}" data-promoted="{{ $isPromoted ? '1' : '0' }}" data-playing-up="{{ $isPlayingUp ? '1' : '0' }}">
                    <div class="flex justify-between items-start mb-3">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-sm font-semibold text-gray-500">#{{ $rank++ }}</span>
                                <a href="{{ route('players.show', $player->id) }}" class="text-lg font-semibold text-blue-600 hover:underline">
                                    {{ $player->first_name }} {{ $player->last_name }}
                                </a>
                                @if(!$league->is_combo)
                                    @if($isPromoted)
                                        <span class="text-yellow-500" title="Promoted to {{ number_format($player->USTA_rating, 1) }}">🏅</span>
                                    @endif
                                    @if($isPlayingUp)
                                        <span title="Playing up from {{ number_format($player->USTA_rating, 1) }}">⚔️</span>
                                    @endif
                                @endif
                            </div>
                            <a href="{{ route('teams.show', $player->team_id) }}" class="text-sm text-blue-600 hover:underline">
                                {{ $player->team_name }}
                            </a>
                        </div>
                        <div class="flex items-center space-x-2">
                            @if($player->utr_id || $player->tennis_record_link)
                                <button onclick="openPlayerLinksModal({{ $player->id }}, '{{ $player->first_name }} {{ $player->last_name }}', '{{ $player->utr_id }}', '{{ $player->tennis_record_link }}')" class="bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold px-4 py-2 rounded">
                                    🔗 Links
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <span class="font-semibold text-gray-600">UTR Singles:</span>
                            <span class="text-gray-700 ml-1">
                                @if($player->utr_singles_rating)
                                    {{ number_format($player->utr_singles_rating, 2) }}
                                    @if($player->utr_singles_reliable)
                                        <span class="text-green-600 font-bold" title="100% Reliable">✓</span>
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
                                        <span class="text-green-600 font-bold" title="100% Reliable">✓</span>
                                    @endif
                                @else
                                    -
                                @endif
                            </span>
                        </div>
                        <div>
                            <span class="font-semibold text-gray-600">USTA Rating:</span>
                            <span class="text-gray-700 ml-1">
                                @if($player->USTA_dynamic_rating)
                                    @php
                                        $ratingClass = '';
                                        if (!$league->is_combo && $league->NTRP_rating) {
                                            if ($player->USTA_dynamic_rating >= $league->NTRP_rating) {
                                                $ratingClass = 'text-green-600 font-semibold';
                                            } elseif ($league->NTRP_rating > 3.0 && $player->USTA_dynamic_rating <= $league->NTRP_rating - 0.5) {
                                                $ratingClass = 'text-amber-600 font-semibold';
                                            }
                                        }
                                    @endphp
                                    <span class="{{ $ratingClass }}">{{ $player->USTA_dynamic_rating }}</span>
                                @else
                                    -
                                @endif
                            </span>
                        </div>
                        <div>
                            <span class="font-semibold text-gray-600">Singles:</span>
                            <span class="ml-1">
                                @if($player->singles_wins + $player->singles_losses > 0)
                                    <a href="{{ route('players.show', $player->id) }}?court=singles&team={{ $player->team_id }}#match-history" class="hover:underline cursor-pointer"><span class="text-green-600 font-medium">{{ $player->singles_wins }}</span><span class="text-gray-400">-</span><span class="text-red-600 font-medium">{{ $player->singles_losses }}</span></a>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </span>
                        </div>
                        <div>
                            <span class="font-semibold text-gray-600">Doubles:</span>
                            <span class="ml-1">
                                @if($player->doubles_wins + $player->doubles_losses > 0)
                                    <a href="{{ route('players.show', $player->id) }}?court=doubles&team={{ $player->team_id }}#match-history" class="hover:underline cursor-pointer"><span class="text-green-600 font-medium">{{ $player->doubles_wins }}</span><span class="text-gray-400">-</span><span class="text-red-600 font-medium">{{ $player->doubles_losses }}</span></a>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Sync Team Matches Button -->
    @env('local')
        @php
            $teamsWithTennisRecord = $league->teams()->whereNotNull('tennis_record_link')->count();
        @endphp
        @if($league->tennis_record_link && $teamsWithTennisRecord > 0)
            <div class="mt-6 mb-4 flex justify-end space-x-2">
                <form method="POST" action="{{ route('leagues.syncTeamMatches', $league->id) }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 px-4 rounded cursor-pointer" title="Sync matches for all teams in league">
                        📅 Sync Team Matches
                    </button>
                </form>
                <form method="POST" action="{{ route('leagues.syncMatchDetails', $league->id) }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="bg-purple-500 hover:bg-purple-600 text-white font-semibold py-2 px-4 rounded cursor-pointer" title="Sync match details for all league matches">
                        🎾 Sync Match Details
                    </button>
                </form>
            </div>
        @endif
    @endenv

    <!-- Matches Table -->
    <div class="mt-8">
        <div id="matches" class="relative -top-20 invisible h-0"></div>
        <h2 class="text-2xl font-bold text-gray-800 mb-4 px-2 md:px-0">League Matches</h2>
        @if($matches->count() > 0)
            <!-- Mobile Match Cards -->
            <div class="md:hidden space-y-4 px-2 mb-6">
                @foreach($matches as $index => $match)
                    @php
                        $isUnplayed = ($match->home_score === null || $match->away_score === null) ||
                                      ($match->home_score === 0 && $match->away_score === 0);
                    @endphp
                    <div class="bg-white rounded-lg shadow p-4 {{ $isUnplayed ? 'opacity-75' : '' }} cursor-pointer hover:bg-gray-50 transition" onclick="window.location='{{ route('tennis-matches.show', $match->id) }}'">
                        <div class="flex justify-between items-start mb-3">
                            <div>
                                <div class="text-xs text-gray-500 font-semibold mb-1">Match #{{ $index + 1 }}</div>
                                <div class="text-sm {{ $isUnplayed ? 'text-gray-500' : 'text-gray-700' }}">
                                    @if($match->start_time)
                                        {{ $match->start_time->format('M d, Y') }}
                                        <span class="text-xs {{ $isUnplayed ? 'text-gray-400' : 'text-gray-500' }}">{{ $match->start_time->format('g:i A') }}</span>
                                    @else
                                        <span class="text-gray-400">TBD</span>
                                    @endif
                                </div>
                            </div>
                            <div class="text-right">
                                @if($match->home_score !== null && $match->away_score !== null)
                                    <div class="font-bold text-lg">
                                        @if($isUnplayed)
                                            <span class="text-gray-400">{{ $match->home_score }} - {{ $match->away_score }}</span>
                                        @else
                                            <span class="{{ $match->homeWon() ? 'text-green-600' : 'text-gray-900' }}">{{ $match->home_score }}</span>
                                            <span class="text-gray-900"> - </span>
                                            <span class="{{ $match->awayWon() ? 'text-green-600' : 'text-gray-900' }}">{{ $match->away_score }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-gray-400 text-sm">No score</span>
                                @endif
                            </div>
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs text-gray-500 font-medium">Home:</span>
                                <a href="{{ route('teams.show', $match->homeTeam->id) }}" onclick="event.stopPropagation()" class="{{ $isUnplayed ? 'text-gray-500 hover:text-gray-700' : 'text-blue-600 hover:text-blue-800' }} font-medium text-sm">
                                    {{ $match->homeTeam->name }}
                                </a>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-xs text-gray-500 font-medium">Away:</span>
                                <a href="{{ route('teams.show', $match->awayTeam->id) }}" onclick="event.stopPropagation()" class="{{ $isUnplayed ? 'text-gray-500 hover:text-gray-700' : 'text-blue-600 hover:text-blue-800' }} font-medium text-sm">
                                    {{ $match->awayTeam->name }}
                                </a>
                            </div>
                            @if($match->tennis_record_match_link)
                                <div class="pt-2 border-t border-gray-200">
                                    <a href="{{ $match->tennis_record_match_link }}" onclick="event.stopPropagation()" target="_blank" rel="noopener noreferrer" class="text-2xl hover:opacity-70 transition-opacity block text-center" title="View on Tennis Record">
                                        🎾
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Desktop Table View -->
            <div class="hidden md:block bg-white rounded-lg shadow overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">#</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Date & Time</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Home Team</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-600 uppercase">Score</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Away Team</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-600 uppercase">Link</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($matches as $index => $match)
                            @php
                                $isUnplayed = ($match->home_score === null || $match->away_score === null) ||
                                              ($match->home_score === 0 && $match->away_score === 0);
                                $rowClass = $isUnplayed ? 'bg-gray-50 text-gray-500 hover:bg-gray-100' : 'hover:bg-gray-50';
                            @endphp
                            <tr class="{{ $rowClass }}">
                                <td class="px-4 py-2 text-sm {{ $isUnplayed ? 'text-gray-500' : 'text-gray-700' }} font-semibold">
                                    {{ $index + 1 }}
                                </td>
                                <td class="px-4 py-2 text-sm {{ $isUnplayed ? 'text-gray-500' : 'text-gray-700' }}">
                                    @if($match->start_time)
                                        {{ $match->start_time->format('M d, Y') }}
                                        <div class="text-xs {{ $isUnplayed ? 'text-gray-400' : 'text-gray-500' }}">{{ $match->start_time->format('g:i A') }}</div>
                                    @else
                                        <span class="text-gray-400">TBD</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2 text-sm {{ $isUnplayed ? 'text-gray-500' : 'text-gray-700 font-medium' }}">
                                    <a href="{{ route('teams.show', $match->homeTeam->id) }}" class="{{ $isUnplayed ? 'text-gray-400 hover:text-gray-600' : 'text-blue-600 hover:text-blue-800' }}">
                                        {{ $match->homeTeam->name }}
                                    </a>
                                </td>
                                <td class="px-4 py-2 text-sm text-center">
                                    @if($match->home_score !== null && $match->away_score !== null)
                                        <a href="{{ route('tennis-matches.show', $match->id) }}" class="font-semibold hover:underline">
                                            @if($isUnplayed)
                                                <span class="text-gray-400">{{ $match->home_score }} - {{ $match->away_score }}</span>
                                            @else
                                                <span class="{{ $match->homeWon() ? 'text-green-600' : 'text-gray-900' }}">{{ $match->home_score }}</span>
                                                <span class="text-gray-900"> - </span>
                                                <span class="{{ $match->awayWon() ? 'text-green-600' : 'text-gray-900' }}">{{ $match->away_score }}</span>
                                            @endif
                                        </a>
                                    @else
                                        <a href="{{ route('tennis-matches.show', $match->id) }}" class="text-gray-400 italic hover:text-gray-600">Not played</a>
                                    @endif
                                </td>
                                <td class="px-4 py-2 text-sm {{ $isUnplayed ? 'text-gray-500' : 'text-gray-700' }}">
                                    <a href="{{ route('teams.show', $match->awayTeam->id) }}" class="{{ $isUnplayed ? 'text-gray-400 hover:text-gray-600' : 'text-blue-600 hover:text-blue-800' }}">
                                        {{ $match->awayTeam->name }}
                                    </a>
                                </td>
                                <td class="px-4 py-2 text-sm text-center">
                                    @if($match->tennis_record_match_link)
                                        <a href="{{ $match->tennis_record_match_link }}" target="_blank" rel="noopener noreferrer" class="text-2xl hover:opacity-70 transition-opacity" title="View on Tennis Record">
                                            🎾
                                        </a>
                                    @else
                                        <span class="text-gray-300">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="bg-gray-50 border border-gray-200 rounded-lg p-8 text-center">
                <div class="text-gray-500 text-lg mb-2">No matches scheduled yet</div>
                <p class="text-gray-400 text-sm">Use the "Sync Team Matches" button to fetch matches from Tennis Record</p>
            </div>
        @endif
    </div>
    </div>
</div>

<script>
    // Toggle add teams section
    const toggleBtn = document.getElementById('toggleAddTeams');
    const closeBtn = document.getElementById('closeAddTeams');
    const addTeamsSection = document.getElementById('addTeamsSection');

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            addTeamsSection.classList.toggle('hidden');
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function() {
            addTeamsSection.classList.add('hidden');
        });
    }

    // Team search functionality
    const searchInput = document.getElementById('teamSearch');
    const teamItems = document.querySelectorAll('.team-item');

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();

            teamItems.forEach(item => {
                const teamName = item.querySelector('.team-name').textContent.toLowerCase();
                if (teamName.includes(searchTerm)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    }

    // Select all / Clear all functionality
    const selectAllBtn = document.getElementById('selectAllTeams');
    const clearAllBtn = document.getElementById('clearAllTeams');
    const checkboxes = document.querySelectorAll('.team-checkbox');
    const selectedCountSpan = document.getElementById('selectedCount');

    function updateSelectedCount() {
        const checkedCount = document.querySelectorAll('.team-checkbox:checked').length;
        if (selectedCountSpan) {
            selectedCountSpan.textContent = `${checkedCount} selected`;
        }
    }

    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', function() {
            teamItems.forEach(item => {
                if (item.style.display !== 'none') {
                    const checkbox = item.querySelector('.team-checkbox');
                    if (checkbox) checkbox.checked = true;
                }
            });
            updateSelectedCount();
        });
    }

    if (clearAllBtn) {
        clearAllBtn.addEventListener('click', function() {
            checkboxes.forEach(checkbox => checkbox.checked = false);
            updateSelectedCount();
        });
    }

    // Update count on checkbox change
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateSelectedCount);
    });

    // Initialize count
    updateSelectedCount();


    // Player search and filter functionality
    (function () {
        const input = document.getElementById('playerSearch');
        const inputMobile = document.getElementById('playerSearchMobile');
        const clearFiltersBtn = document.getElementById('clearFilters');
        const clearFiltersBtnMobile = document.getElementById('clearFiltersMobile');
        const rows = Array.from(document.querySelectorAll('tbody tr[data-name]'));
        const cards = Array.from(document.querySelectorAll('#playerCards > div[data-name]'));
        let t;

        window.applyFilters = function() {
            const searchTerm = (input ? input.value.trim().toLowerCase() : '') || (inputMobile ? inputMobile.value.trim().toLowerCase() : '');

            // Get filter states from URL
            const urlParams = new URLSearchParams(window.location.search);
            const singlesVerified = urlParams.get('singles_verified') === '1';
            const doublesVerified = urlParams.get('doubles_verified') === '1';
            const promoted = urlParams.get('promoted') === '1';
            const playingUp = urlParams.get('playing_up') === '1';

            let visibleRank = 1;
            let visiblePlayers = 0;
            let visiblePlayersWithUtr = 0;
            let visiblePlayersWithTR = 0;
            const visibleTeamIds = new Set();

            const totalPlayers = rows.length;
            const totalPlayersWithUtr = rows.filter(row => row.getAttribute('data-has-utr') === '1').length;
            const totalPlayersWithTR = rows.filter(row => row.getAttribute('data-has-tr') === '1').length;

            // Filter table rows
            rows.forEach(row => {
                const name = row.getAttribute('data-name') || '';
                const teamId = row.getAttribute('data-team-id') || '';
                const hasUtr = row.getAttribute('data-has-utr') === '1';
                const hasTR = row.getAttribute('data-has-tr') === '1';
                const singlesReliable = row.getAttribute('data-singles-reliable') === '1';
                const doublesReliable = row.getAttribute('data-doubles-reliable') === '1';
                const isPromoted = row.getAttribute('data-promoted') === '1';
                const isPlayingUp = row.getAttribute('data-playing-up') === '1';

                const matchesSearch = !searchTerm || name.includes(searchTerm);
                const matchesSinglesVerified = !singlesVerified || singlesReliable;
                const matchesDoublesVerified = !doublesVerified || doublesReliable;
                const matchesPromoted = !promoted || isPromoted;
                const matchesPlayingUp = !playingUp || isPlayingUp;

                const show = matchesSearch && matchesSinglesVerified && matchesDoublesVerified && matchesPromoted && matchesPlayingUp;
                row.style.display = show ? '' : 'none';

                // Update rank and counts for visible rows
                if (show) {
                    const rankCell = row.querySelector('td:first-child');
                    if (rankCell) {
                        rankCell.textContent = visibleRank++;
                    }
                    visiblePlayers++;
                    if (hasUtr) visiblePlayersWithUtr++;
                    if (hasTR) visiblePlayersWithTR++;
                    if (teamId) visibleTeamIds.add(teamId);
                }
            });

            // Filter mobile cards (reset rank counter)
            visibleRank = 1;
            cards.forEach(card => {
                const name = card.getAttribute('data-name') || '';
                const teamId = card.getAttribute('data-team-id') || '';
                const singlesReliable = card.getAttribute('data-singles-reliable') === '1';
                const doublesReliable = card.getAttribute('data-doubles-reliable') === '1';
                const isPromoted = card.getAttribute('data-promoted') === '1';
                const isPlayingUp = card.getAttribute('data-playing-up') === '1';

                const matchesSearch = !searchTerm || name.includes(searchTerm);
                const matchesSinglesVerified = !singlesVerified || singlesReliable;
                const matchesDoublesVerified = !doublesVerified || doublesReliable;
                const matchesPromoted = !promoted || isPromoted;
                const matchesPlayingUp = !playingUp || isPlayingUp;

                const show = matchesSearch && matchesSinglesVerified && matchesDoublesVerified && matchesPromoted && matchesPlayingUp;
                card.style.display = show ? '' : 'none';

                // Update rank in mobile cards
                if (show) {
                    const rankSpan = card.querySelector('.text-sm.font-semibold.text-gray-500');
                    if (rankSpan) {
                        rankSpan.textContent = '#' + visibleRank++;
                    }
                }
            });

            // Update header text
            const isFiltered = searchTerm.length > 0 || singlesVerified || doublesVerified || promoted || playingUp;
            document.getElementById('filterStatus').textContent = isFiltered ? 'Filtered Players' : 'All Players in League';
            document.getElementById('visiblePlayersCount').textContent = visiblePlayers;
            document.getElementById('playersLabel').textContent = visiblePlayers === 1 ? 'player' : 'players';
            document.getElementById('totalPlayersText').textContent = isFiltered ? ` of ${totalPlayers}` : '';
            document.getElementById('visibleTeamsCount').textContent = visibleTeamIds.size;
            document.getElementById('teamsLabel').textContent = visibleTeamIds.size === 1 ? 'team' : 'teams';
            document.getElementById('totalTeamsText').textContent = isFiltered ? ` of ${totalTeams}` : '';

            // Update UTR counts
            const visibleUtrCountEl = document.getElementById('visibleUtrCount');
            const totalUtrTextEl = document.getElementById('totalUtrText');
            if (visibleUtrCountEl) {
                visibleUtrCountEl.textContent = visiblePlayersWithUtr;
                if (totalUtrTextEl) {
                    totalUtrTextEl.textContent = isFiltered ? ` of ${totalPlayersWithUtr}` : '';
                }
            }

            // Update button counts and team IDs
            const selectedTeamIdsForSync = Array.from(visibleTeamIds);
            const syncTeamIdsEl = document.getElementById('syncTeamIds');
            const updateUtrTeamIdsEl = document.getElementById('updateUtrTeamIds');
            const syncTrProfilesTeamIdsEl = document.getElementById('syncTrProfilesTeamIds');
            const syncTeamsCountEl = document.getElementById('syncTeamsCount');
            const updateUtrCountEl = document.getElementById('updateUtrCount');
            const syncTrProfilesCountEl = document.getElementById('syncTrProfilesCount');

            if (syncTeamIdsEl) syncTeamIdsEl.value = selectedTeamIdsForSync.join(',');
            if (updateUtrTeamIdsEl) updateUtrTeamIdsEl.value = selectedTeamIdsForSync.join(',');
            if (syncTrProfilesTeamIdsEl) syncTrProfilesTeamIdsEl.value = selectedTeamIdsForSync.join(',');
            if (syncTeamsCountEl) syncTeamsCountEl.textContent = selectedTeamIdsForSync.length;
            if (updateUtrCountEl) updateUtrCountEl.textContent = visiblePlayersWithUtr;
            if (syncTrProfilesCountEl) syncTrProfilesCountEl.textContent = visiblePlayersWithTR;

            // Show clear all filters button when there's any active filter
            const hasSearch = searchTerm.length > 0;
            const hasAnyFilter = hasSearch || singlesVerified || doublesVerified || promoted || playingUp;
            if (clearFiltersBtn) {
                clearFiltersBtn.classList.toggle('invisible', !hasAnyFilter);
                clearFiltersBtn.style.pointerEvents = hasAnyFilter ? 'auto' : 'none';
            }
            if (clearFiltersBtnMobile) {
                clearFiltersBtnMobile.classList.toggle('invisible', !hasAnyFilter);
                clearFiltersBtnMobile.style.pointerEvents = hasAnyFilter ? 'auto' : 'none';
            }
        }

        function debouncedFilter() {
            clearTimeout(t);
            t = setTimeout(() => {
                updateSearchURL();
            }, 150);
        }

        function updateSearchURL() {
            const url = new URL(window.location);
            const searchTerm = input.value.trim();

            if (searchTerm) {
                url.searchParams.set('search', searchTerm);
            } else {
                url.searchParams.delete('search');
            }

            url.hash = 'players';
            window.history.pushState({}, '', decodeURIComponent(url.toString()));
            applyFilters();
        }

        if (input) {
            input.addEventListener('input', debouncedFilter);
        }
        if (inputMobile) {
            inputMobile.addEventListener('input', debouncedFilter);
        }

        clearFiltersBtn.addEventListener('click', () => {
            input.value = '';

            // Clear UTR verified filter checkmarks
            const filterSingles = document.getElementById('filterSinglesReliable');
            const filterDoubles = document.getElementById('filterDoublesReliable');
            const filterPromoted = document.getElementById('filterPromoted');
            const filterPlayingUp = document.getElementById('filterPlayingUp');
            if (filterSingles) {
                filterSingles.classList.remove('text-green-600');
                filterSingles.classList.add('text-gray-400');
            }
            if (filterDoubles) {
                filterDoubles.classList.remove('text-green-600');
                filterDoubles.classList.add('text-gray-400');
            }
            if (filterPromoted) {
                filterPromoted.classList.add('grayscale', 'opacity-50');
            }
            if (filterPlayingUp) {
                filterPlayingUp.classList.add('grayscale', 'opacity-50');
            }

            // Clear URL params
            const url = new URL(window.location);
            url.searchParams.delete('search');
            url.searchParams.delete('singles_verified');
            url.searchParams.delete('doubles_verified');
            url.searchParams.delete('promoted');
            url.searchParams.delete('playing_up');
            url.hash = 'players';
            window.history.pushState({}, '', decodeURIComponent(url.toString()));

            applyFilters();
        });

        // Apply filters on page load to respect query params
        applyFilters();
    })();

    // Tennis Record League Creation Progress tracking
    (function() {
        const progressContainer = document.getElementById('leagueProgressContainer');
        const progressBar = document.getElementById('leagueProgressBar');
        const progressTitle = document.getElementById('leagueProgressTitle');
        const progressMessage = document.getElementById('leagueProgressMessage');
        const progressDetails = document.getElementById('leagueProgressDetails');
        let progressInterval;

        // Check if we have a league job key from the session
        @if(session('tennis_record_league_job_key'))
            const leagueJobKey = '{{ session('tennis_record_league_job_key') }}';
            startLeagueProgressTracking(leagueJobKey);
        @endif

        function showLeagueProgress() {
            progressContainer.classList.remove('hidden');
        }

        function hideLeagueProgress() {
            progressContainer.classList.add('hidden');
        }

        function startLeagueProgressTracking(jobKey) {
            showLeagueProgress();

            progressInterval = setInterval(() => {
                fetch(`{{ route('leagues.leagueCreationProgress') }}?job_key=${jobKey}`)
                    .then(response => response.json())
                    .then(data => {
                        updateLeagueProgress(data);

                        if (data.status === 'completed') {
                            clearInterval(progressInterval);
                            setTimeout(() => {
                                hideLeagueProgress();
                                window.location.reload();
                            }, 3000);
                        } else if (data.status === 'failed') {
                            clearInterval(progressInterval);
                            hideLeagueProgress();
                            alert('League team creation failed. Please check the URL and try again.');
                        }
                    })
                    .catch(error => {
                        console.error('Progress check error:', error);
                        clearInterval(progressInterval);
                        hideLeagueProgress();
                    });
            }, 2000); // Check every 2 seconds
        }

        function updateLeagueProgress(data) {
            progressBar.style.width = data.percentage + '%';
            progressMessage.textContent = data.message;

            let details = '';
            if (data.data && data.data.league_name) {
                details += `League: ${data.data.league_name}`;
            }
            if (data.data && data.data.current_team) {
                details += ` | Current: ${data.data.current_team}`;
            }
            if (data.data && data.data.total_teams) {
                details += ` | Progress: ${data.data.teams_processed || 0}/${data.data.total_teams}`;
            }
            if (data.data && data.data.teams_created !== undefined) {
                details += ` | Created: ${data.data.teams_created}`;
            }
            if (data.data && data.data.teams_existing !== undefined) {
                details += ` | Existing: ${data.data.teams_existing}`;
            }
            if (data.data && data.data.current_action) {
                details += ` | ${data.data.current_action}`;
            }

            progressDetails.textContent = details;
        }
    })();

    // Tennis Record Profile Sync Progress tracking
    (function() {
        const progressContainer = document.getElementById('trSyncProgressContainer');
        const progressBar = document.getElementById('trSyncProgressBar');
        const progressTitle = document.getElementById('trSyncProgressTitle');
        const progressMessage = document.getElementById('trSyncProgressMessage');
        const progressDetails = document.getElementById('trSyncProgressDetails');
        let progressInterval;

        // Check if we have a TR sync job key from the session
        @if(session('tr_sync_job_key'))
            const trSyncJobKey = '{{ session('tr_sync_job_key') }}';
            startTrSyncProgressTracking(trSyncJobKey);
        @endif

        function showTrSyncProgress() {
            progressContainer.classList.remove('hidden');
        }

        function hideTrSyncProgress() {
            progressContainer.classList.add('hidden');
        }

        function startTrSyncProgressTracking(jobKey) {
            showTrSyncProgress();

            progressInterval = setInterval(() => {
                fetch(`{{ route('leagues.trSyncProgress') }}?job_key=${jobKey}`)
                    .then(response => response.json())
                    .then(data => {
                        updateTrSyncProgress(data);

                        if (data.status === 'completed') {
                            clearInterval(progressInterval);
                            setTimeout(() => {
                                hideTrSyncProgress();
                                window.location.reload();
                            }, 3000);
                        } else if (data.status === 'failed') {
                            clearInterval(progressInterval);
                            hideTrSyncProgress();
                            alert('Tennis Record profile sync failed. Please check the logs for details.');
                        }
                    })
                    .catch(error => {
                        console.error('TR sync progress check error:', error);
                        clearInterval(progressInterval);
                        hideTrSyncProgress();
                    });
            }, 2000); // Check every 2 seconds
        }

        function updateTrSyncProgress(data) {
            progressBar.style.width = data.percentage + '%';
            progressMessage.textContent = data.message;

            let details = '';
            if (data.data && data.data.total_players) {
                details += `Total players: ${data.data.total_players}`;
            }
            if (data.data && data.data.updated !== undefined) {
                details += ` | Updated: ${data.data.updated}`;
            }
            if (data.data && data.data.skipped !== undefined && data.data.skipped > 0) {
                details += ` | Skipped: ${data.data.skipped}`;
            }
            if (data.data && data.data.errors !== undefined) {
                details += ` | Errors: ${data.data.errors}`;
            }
            if (data.data && data.data.current_player) {
                details += ` | Current: ${data.data.current_player}`;
            }

            progressDetails.textContent = details;
        }
    })();

    // UTR Selection Form Handler
    (function() {
        const utrForms = document.querySelectorAll('.utr-selection-form');
        const notificationsArea = document.getElementById('utr-success-notifications');

        utrForms.forEach(form => {
            form.addEventListener('submit', async function(e) {
                e.preventDefault();

                const formData = new FormData(this);
                const playerId = this.dataset.playerId;
                const playerName = this.dataset.playerName;
                const actionUrl = this.dataset.action;

                try {
                    const response = await fetch(actionUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });

                    const data = await response.json();
                    console.log('Response:', response.status, data);

                    if (response.ok && data.success) {
                        // Show success notification
                        const notification = document.createElement('div');
                        notification.className = 'bg-green-100 text-green-700 p-2 rounded shadow-lg transition-opacity duration-500';
                        notification.textContent = data.message;
                        notificationsArea.appendChild(notification);

                        // Fade out notification after 3 seconds
                        setTimeout(() => {
                            notification.style.opacity = '0';
                            setTimeout(() => notification.remove(), 500);
                        }, 3000);

                        // Fade out and remove the player's results section
                        const playerResultsDiv = document.getElementById('player-results-' + playerId);
                        if (playerResultsDiv) {
                            playerResultsDiv.style.transition = 'opacity 0.5s';
                            playerResultsDiv.style.opacity = '0';
                            setTimeout(() => playerResultsDiv.remove(), 500);
                        }
                    } else {
                        // Show error notification
                        const notification = document.createElement('div');
                        notification.className = 'bg-red-100 text-red-700 p-2 rounded shadow-lg';
                        notification.textContent = 'Error: ' + (data.message || data.error || JSON.stringify(data) || 'Failed to save UTR data');
                        notificationsArea.appendChild(notification);

                        // Remove error notification after 5 seconds
                        setTimeout(() => notification.remove(), 5000);
                    }
                } catch (error) {
                    console.error('Error:', error);
                    const notification = document.createElement('div');
                    notification.className = 'bg-red-100 text-red-700 p-2 rounded shadow-lg';
                    notification.textContent = 'Network error: ' + error.message;
                    notificationsArea.appendChild(notification);

                    // Remove error notification after 5 seconds
                    setTimeout(() => notification.remove(), 5000);
                }
            });
        });
    })();

    // UTR Rating Filter
    (function() {
        const filterSingles = document.getElementById('filterSinglesReliable');
        const filterDoubles = document.getElementById('filterDoublesReliable');
        let singlesActive = {{ request('singles_verified') ? 'true' : 'false' }};
        let doublesActive = {{ request('doubles_verified') ? 'true' : 'false' }};

        function toggleSingles(e) {
            e.stopPropagation();
            singlesActive = !singlesActive;
            filterSingles.classList.toggle('text-green-600', singlesActive);
            filterSingles.classList.toggle('text-gray-400', !singlesActive);
            updateURL();
        }

        function toggleDoubles(e) {
            e.stopPropagation();
            doublesActive = !doublesActive;
            filterDoubles.classList.toggle('text-green-600', doublesActive);
            filterDoubles.classList.toggle('text-gray-400', !doublesActive);
            updateURL();
        }

        function updateURL() {
            const url = new URL(window.location);

            if (singlesActive) {
                url.searchParams.set('singles_verified', '1');
            } else {
                url.searchParams.delete('singles_verified');
            }

            if (doublesActive) {
                url.searchParams.set('doubles_verified', '1');
            } else {
                url.searchParams.delete('doubles_verified');
            }

            url.hash = 'players';
            window.history.pushState({}, '', decodeURIComponent(url.toString()));

            // Call the global applyFilters which handles all filters together
            if (window.applyFilters) {
                window.applyFilters();
            }
        }

        if (filterSingles) {
            filterSingles.addEventListener('click', toggleSingles);
        }
        if (filterDoubles) {
            filterDoubles.addEventListener('click', toggleDoubles);
        }
    })();

    // Promoted Players Filter
    (function() {
        const filterPromoted = document.getElementById('filterPromoted');
        let promotedActive = {{ request('promoted') ? 'true' : 'false' }};

        function togglePromoted(e) {
            e.stopPropagation();
            promotedActive = !promotedActive;
            if (promotedActive) {
                filterPromoted.classList.remove('grayscale', 'opacity-50');
            } else {
                filterPromoted.classList.add('grayscale', 'opacity-50');
            }
            updateURL();
        }

        function updateURL() {
            const url = new URL(window.location);

            if (promotedActive) {
                url.searchParams.set('promoted', '1');
            } else {
                url.searchParams.delete('promoted');
            }

            url.hash = 'players';
            window.history.pushState({}, '', decodeURIComponent(url.toString()));

            // Call the global applyFilters which handles all filters together
            if (window.applyFilters) {
                window.applyFilters();
            }
        }

        if (filterPromoted) {
            filterPromoted.addEventListener('click', togglePromoted);
        }
    })();

    // Playing Up Filter
    (function() {
        const filterPlayingUp = document.getElementById('filterPlayingUp');
        let playingUpActive = {{ request('playing_up') ? 'true' : 'false' }};

        function togglePlayingUp(e) {
            e.stopPropagation();
            playingUpActive = !playingUpActive;
            if (playingUpActive) {
                filterPlayingUp.classList.remove('grayscale', 'opacity-50');
            } else {
                filterPlayingUp.classList.add('grayscale', 'opacity-50');
            }
            updateURL();
        }

        function updateURL() {
            const url = new URL(window.location);

            if (playingUpActive) {
                url.searchParams.set('playing_up', '1');
            } else {
                url.searchParams.delete('playing_up');
            }

            url.hash = 'players';
            window.history.pushState({}, '', decodeURIComponent(url.toString()));

            // Call the global applyFilters which handles all filters together
            if (window.applyFilters) {
                window.applyFilters();
            }
        }

        if (filterPlayingUp) {
            filterPlayingUp.addEventListener('click', togglePlayingUp);
        }
    })();

    // Preserve filters when clicking sort links
    (function() {
        const sortLinks = document.querySelectorAll('thead a[href*="sort="]');

        sortLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();

                // Get the current URL parameters
                const currentParams = new URLSearchParams(window.location.search);

                // Get the sort link's URL
                const sortUrl = new URL(this.href);

                // Preserve filter parameters from current URL
                const filterParams = ['teams', 'search', 'singles_verified', 'doubles_verified', 'promoted', 'playing_up'];
                filterParams.forEach(param => {
                    const value = currentParams.get(param);
                    if (value) {
                        sortUrl.searchParams.set(param, value);
                    }
                });

                // Navigate to the updated URL
                sortUrl.hash = 'players';
                window.location.href = sortUrl.toString();
            });
        });
    })();

    // League Lineup Comparison Chart
    @if($leagueLineupData && count($leagueLineupData) > 0)
        const leagueLineupData = @json($leagueLineupData);
        const leagueNtrpRating = {{ $league->NTRP_rating ?? 'null' }};
        let currentLeagueRatingType = 'utr';
        let leagueVerifiedOnlyEnabled = false;

        function renderLeagueLineupChart() {
            const chartContainer = document.getElementById('leagueLineupChart');
            if (!chartContainer) return;

            const positions = [1, 2, 3, 4, 5, 6];
            let minRating = Infinity;
            let maxRating = -Infinity;

            // Sort and position players based on selected rating type
            const sortedTeamData = leagueLineupData.map(team => {
                // Sort players by selected rating (highest first)
                const sortedPlayers = [...team.players]
                    .filter(player => {
                        const rating = currentLeagueRatingType === 'utr' ? player.utr_singles : player.usta_dynamic;
                        if (rating == null) return false;

                        // If verified filter is enabled and viewing UTR, only show verified players
                        if (leagueVerifiedOnlyEnabled && currentLeagueRatingType === 'utr') {
                            return player.utr_singles_reliable === true;
                        }

                        return true;
                    })
                    .sort((a, b) => {
                        const ratingA = currentLeagueRatingType === 'utr' ? a.utr_singles : a.usta_dynamic;
                        const ratingB = currentLeagueRatingType === 'utr' ? b.utr_singles : b.usta_dynamic;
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
                    const rating = currentLeagueRatingType === 'utr' ? player.utr_singles : player.usta_dynamic;
                    if (rating) {
                        minRating = Math.min(minRating, rating);
                        maxRating = Math.max(maxRating, rating);
                    }
                });
            });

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

            // Get court averages from courtStats data
            const courtStats = @json($courtStats ?? []);
            const leagueAverages = {};
            [1, 2].forEach(pos => {
                const courtStat = courtStats.find(s => s.court_type === 'singles' && parseInt(s.court_number) === pos);
                if (courtStat) {
                    const avg = currentLeagueRatingType === 'utr' ? courtStat.avg_utr_singles : courtStat.avg_usta_dynamic;
                    if (avg) leagueAverages[pos] = avg;
                }
            });

            // Store league average lines to draw later (after axis labels, before dots)
            const avgLineColors = { 1: '#dc2626', 2: '#2563eb' }; // Red for #1, Blue for #2
            const singlesCourtResultsUrls = {
                1: "{{ route("leagues.courtResults", [$league->id, "singles", 1]) }}",
                2: "{{ route("leagues.courtResults", [$league->id, "singles", 2]) }}"
            };
            let avgLinesSvg = '';
            Object.entries(leagueAverages).forEach(([pos, avgRating]) => {
                const y = yScale(avgRating);
                const color = avgLineColors[pos];
                const url = singlesCourtResultsUrls[pos] || '';
                // Visible dashed line
                avgLinesSvg += `<line x1="${margin.left}" y1="${y}" x2="${width - margin.right}" y2="${y}" stroke="${color}" stroke-width="2" stroke-dasharray="6,4" opacity="0.7"/>`;
                // Invisible thick hitbox for hover/click
                avgLinesSvg += `<line x1="${margin.left}" y1="${y}" x2="${width - margin.right}" y2="${y}" stroke="transparent" stroke-width="15" class="league-avg-line" data-pos="${pos}" data-avg="${avgRating.toFixed(2)}" data-url="${url}" style="cursor: pointer;"/>`;
            });
            svg += avgLinesSvg;

            // Draw axis labels
            const ratingLabel = currentLeagueRatingType === 'utr' ? 'Singles UTR' : 'USTA Dynamic Rating';
            // Y-axis label (rotated)
            svg += `<text x="${-height / 2}" y="15" transform="rotate(-90)" text-anchor="middle" font-size="13" font-weight="600" fill="#374151">${ratingLabel}</text>`;
            // X-axis label (below position numbers)
            svg += `<text x="${margin.left + chartWidth / 2}" y="${height - 15}" text-anchor="middle" font-size="13" font-weight="600" fill="#374151">Lineup Position by ${currentLeagueRatingType.toUpperCase()}</text>`;

            // Colors for teams
            const colors = ['#3b82f6', '#ef4444', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#06b6d4', '#84cc16'];

            // Collect all points first to detect overlaps
            const allLeaguePoints = [];
            sortedTeamData.forEach((teamData, teamIndex) => {
                const color = colors[teamIndex % colors.length];
                const radius = 5;
                const opacity = 0.7;

                teamData.players.forEach(player => {
                    const rating = currentLeagueRatingType === 'utr' ? player.utr_singles : player.usta_dynamic;
                    if (rating) {
                        allLeaguePoints.push({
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
            const leaguePointGroups = [];
            allLeaguePoints.forEach(point => {
                // Find if this point should join an existing group
                let joinedGroup = false;
                for (let group of leaguePointGroups) {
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
                    leaguePointGroups.push([point]);
                }
            });

            // Draw dots with jitter for overlapping points
            leaguePointGroups.forEach(group => {
                group.forEach((point, index) => {
                    let x = xScale(point.position);
                    const y = yScale(point.rating);

                    // If multiple points in group, spread them horizontally
                    if (group.length > 1) {
                        const totalWidth = (group.length - 1) * 12; // 12px between dots
                        const offset = (index * 12) - (totalWidth / 2);
                        x += offset;
                    }

                    // Check if player is promoted (USTA rating > league NTRP)
                    const isPromoted = leagueNtrpRating && point.player.usta_rating && point.player.usta_rating > leagueNtrpRating;
                    const strokeStyle = isPromoted ? 'stroke="#000000" stroke-width="2"' : '';

                    svg += `<circle cx="${x}" cy="${y}" r="${point.radius}" fill="${point.color}" opacity="${point.opacity}" ${strokeStyle} class="league-lineup-dot"
                            data-team="${point.teamData.team_name}"
                            data-player="${point.player.name}"
                            data-player-id="${point.player.id}"
                            data-position="${point.position}"
                            data-utr="${point.player.utr_singles || 'N/A'}"
                            data-usta="${point.player.usta_dynamic || 'N/A'}"
                            data-usta-rating="${point.player.usta_rating || ''}"
                            style="cursor: pointer;"/>`;
                });
            });

            // Draw legend with clickable team names
            let legendY = margin.top;
            sortedTeamData.forEach((teamData, teamIndex) => {
                const color = colors[teamIndex % colors.length];

                svg += `<rect x="${width - margin.right + 10}" y="${legendY}" width="15" height="15" fill="${color}"/>`;
                svg += `<a href="/teams/${teamData.team_id}" class="legend-team-link"><text x="${width - margin.right + 30}" y="${legendY + 12}" font-size="12" fill="#374151" style="cursor: pointer;" class="hover:underline">${teamData.team_name}</text></a>`;
                legendY += 25;
            });

            svg += '</svg>';
            chartContainer.innerHTML = svg;

            // Add click handler for player dots
            const dots = chartContainer.querySelectorAll('.league-lineup-dot');
            dots.forEach(dot => {
                dot.addEventListener('click', function() {
                    const playerId = this.dataset.playerId;
                    if (playerId) {
                        window.location.href = `/players/${playerId}`;
                    }
                });

                dot.addEventListener('mouseenter', function(e) {
                    // Increase dot size on hover
                    const currentRadius = parseFloat(this.getAttribute('r'));
                    this.dataset.originalRadius = currentRadius;
                    this.setAttribute('r', currentRadius + 3);

                    const team = this.dataset.team;
                    const player = this.dataset.player;
                    const position = this.dataset.position;
                    const utr = this.dataset.utr;
                    const usta = this.dataset.usta;
                    const ustaRating = parseFloat(this.dataset.ustaRating);

                    // Determine promoted/playing up status
                    let statusIcon = '';
                    if (leagueNtrpRating && ustaRating) {
                        if (ustaRating > leagueNtrpRating) {
                            statusIcon = '<span title="Promoted">🏅</span> ';
                        } else if (ustaRating < leagueNtrpRating) {
                            statusIcon = '<span title="Playing Up">⚔️</span> ';
                        }
                    }

                    const tooltip = document.createElement('div');
                    tooltip.id = 'league-lineup-tooltip';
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

                    const ratingLine = currentLeagueRatingType === 'utr'
                        ? `<div>UTR: ${utr}</div>`
                        : `<div>UTR: ${utr}</div><div>USTA: ${usta}</div>`;

                    tooltip.innerHTML = `
                        <div style="font-weight: bold;">${statusIcon}${player}</div>
                        <div>${team} - #${position}</div>
                        ${ratingLine}
                    `;
                    document.body.appendChild(tooltip);
                });

                dot.addEventListener('mouseleave', function() {
                    // Restore original dot size
                    const originalRadius = this.dataset.originalRadius;
                    if (originalRadius) {
                        this.setAttribute('r', originalRadius);
                    }

                    const tooltip = document.getElementById('league-lineup-tooltip');
                    if (tooltip) {
                        tooltip.remove();
                    }
                });

                dot.addEventListener('mousemove', function(e) {
                    const tooltip = document.getElementById('league-lineup-tooltip');
                    if (tooltip) {
                        tooltip.style.left = e.clientX + 10 + 'px';
                        tooltip.style.top = e.clientY + 10 + 'px';
                    }
                });
            });

            // Add hover tooltips for average lines
            const avgLines = chartContainer.querySelectorAll('.league-avg-line');
            avgLines.forEach(line => {
                line.addEventListener('mouseenter', function(e) {
                    const pos = this.dataset.pos;
                    const avg = this.dataset.avg;

                    const tooltip = document.createElement('div');
                    tooltip.id = 'league-avg-line-tooltip';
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
                    tooltip.innerHTML = `<div style="font-weight: bold;">Singles #${pos} League Average</div><div>${avg}</div>`;
                    document.body.appendChild(tooltip);
                });

                line.addEventListener('mouseleave', function() {
                    const tooltip = document.getElementById('league-avg-line-tooltip');
                    if (tooltip) tooltip.remove();
                });

                line.addEventListener('mousemove', function(e) {
                    const tooltip = document.getElementById('league-avg-line-tooltip');
                    if (tooltip) {
                        tooltip.style.left = e.clientX + 10 + 'px';
                        tooltip.style.top = e.clientY + 10 + 'px';
                    }
                });

                line.addEventListener('click', function() {
                    const url = this.dataset.url;
                    if (url) window.location.href = url;
                });
            });
        }

        // Toggle buttons
        const toggleLeagueUTR = document.getElementById('toggleLeagueUTR');
        const toggleLeagueUSTA = document.getElementById('toggleLeagueUSTA');
        const leagueVerifiedOnlyFilter = document.getElementById('leagueVerifiedOnlyFilter');

        if (toggleLeagueUTR && toggleLeagueUSTA) {
            toggleLeagueUTR.addEventListener('click', function() {
                currentLeagueRatingType = 'utr';
                toggleLeagueUTR.classList.remove('bg-gray-300', 'text-gray-700');
                toggleLeagueUTR.classList.add('bg-blue-500', 'text-white');
                toggleLeagueUSTA.classList.remove('bg-blue-500', 'text-white');
                toggleLeagueUSTA.classList.add('bg-gray-300', 'text-gray-700');
                renderLeagueLineupChart();
            });

            toggleLeagueUSTA.addEventListener('click', function() {
                currentLeagueRatingType = 'usta';
                toggleLeagueUSTA.classList.remove('bg-gray-300', 'text-gray-700');
                toggleLeagueUSTA.classList.add('bg-blue-500', 'text-white');
                toggleLeagueUTR.classList.remove('bg-blue-500', 'text-white');
                toggleLeagueUTR.classList.add('bg-gray-300', 'text-gray-700');
                renderLeagueLineupChart();
            });
        }

        // Verified filter checkbox
        if (leagueVerifiedOnlyFilter) {
            leagueVerifiedOnlyFilter.addEventListener('change', function() {
                leagueVerifiedOnlyEnabled = this.checked;
                renderLeagueLineupChart();
            });
        }

        // Initial render
        renderLeagueLineupChart();

        // Re-render on window resize
        window.addEventListener('resize', renderLeagueLineupChart);
    @endif

    // League Doubles Lineup Comparison Chart
    @if($leagueDoublesLineupData && count($leagueDoublesLineupData) > 0)
        const leagueDoublesLineupData = @json($leagueDoublesLineupData);
        const doublesLeagueNtrpRating = {{ $league->NTRP_rating ?? 'null' }};
        let currentLeagueDoublesRatingType = 'utr';
        let leagueDoublesVerifiedOnlyEnabled = false;

        function renderLeagueDoublesLineupChart() {
            const chartContainer = document.getElementById('leagueDoublesLineupChart');
            if (!chartContainer) return;

            const positions = [1, 2, 3, 4, 5, 6, 7, 8];
            let minRating = Infinity;
            let maxRating = -Infinity;

            // Sort and position players based on selected rating type
            const sortedTeamData = leagueDoublesLineupData.map(team => {
                // Sort players by selected rating (highest first)
                const sortedPlayers = [...team.players]
                    .filter(player => {
                        const rating = currentLeagueDoublesRatingType === 'utr' ? player.utr_doubles : player.usta_dynamic;
                        if (rating == null) return false;

                        // If verified filter is enabled and viewing UTR, only show verified players
                        if (leagueDoublesVerifiedOnlyEnabled && currentLeagueDoublesRatingType === 'utr') {
                            return player.utr_doubles_reliable === true;
                        }

                        return true;
                    })
                    .sort((a, b) => {
                        const ratingA = currentLeagueDoublesRatingType === 'utr' ? a.utr_doubles : a.usta_dynamic;
                        const ratingB = currentLeagueDoublesRatingType === 'utr' ? b.utr_doubles : b.usta_dynamic;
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
                    const rating = currentLeagueDoublesRatingType === 'utr' ? player.utr_doubles : player.usta_dynamic;
                    if (rating) {
                        minRating = Math.min(minRating, rating);
                        maxRating = Math.max(maxRating, rating);
                    }
                });
            });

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

            // Get court averages from courtStats data
            const doublesCourtStats = @json($courtStats ?? []);
            const doublesLeagueAverages = {};
            [1, 2, 3].forEach(pos => {
                const courtStat = doublesCourtStats.find(s => s.court_type === 'doubles' && parseInt(s.court_number) === pos);
                if (courtStat) {
                    const avg = currentLeagueDoublesRatingType === 'utr' ? courtStat.avg_utr_doubles : courtStat.avg_usta_dynamic;
                    if (avg) doublesLeagueAverages[pos] = avg;
                }
            });

            // Store league average lines to draw later (after axis labels, before dots)
            const doublesAvgLineColors = { 1: '#dc2626', 2: '#2563eb', 3: '#059669' }; // Red for #1, Blue for #2, Green for #3
            const doublesCourtResultsUrls = {
                1: "{{ route("leagues.courtResults", [$league->id, "doubles", 1]) }}",
                2: "{{ route("leagues.courtResults", [$league->id, "doubles", 2]) }}",
                3: "{{ route("leagues.courtResults", [$league->id, "doubles", 3]) }}"
            };
            let doublesAvgLinesSvg = '';
            Object.entries(doublesLeagueAverages).forEach(([pos, avgRating]) => {
                const y = yScale(avgRating);
                const color = doublesAvgLineColors[pos];
                const url = doublesCourtResultsUrls[pos] || '';
                // Visible dashed line
                doublesAvgLinesSvg += `<line x1="${margin.left}" y1="${y}" x2="${width - margin.right}" y2="${y}" stroke="${color}" stroke-width="2" stroke-dasharray="6,4" opacity="0.7"/>`;
                // Invisible thick hitbox for hover/click
                doublesAvgLinesSvg += `<line x1="${margin.left}" y1="${y}" x2="${width - margin.right}" y2="${y}" stroke="transparent" stroke-width="15" class="league-doubles-avg-line" data-pos="${pos}" data-avg="${avgRating.toFixed(2)}" data-url="${url}" style="cursor: pointer;"/>`;
            });
            svg += doublesAvgLinesSvg;

            // Draw axis labels
            const ratingLabel = currentLeagueDoublesRatingType === 'utr' ? 'Doubles UTR' : 'USTA Dynamic Rating';
            // Y-axis label (rotated)
            svg += `<text x="${-height / 2}" y="15" transform="rotate(-90)" text-anchor="middle" font-size="13" font-weight="600" fill="#374151">${ratingLabel}</text>`;
            // X-axis label (below position numbers)
            svg += `<text x="${margin.left + chartWidth / 2}" y="${height - 15}" text-anchor="middle" font-size="13" font-weight="600" fill="#374151">Lineup Position by ${currentLeagueDoublesRatingType.toUpperCase()}</text>`;

            // Colors for teams
            const colors = ['#3b82f6', '#ef4444', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#06b6d4', '#84cc16'];

            // Collect all points first to detect overlaps
            const allLeagueDoublesPoints = [];
            sortedTeamData.forEach((teamData, teamIndex) => {
                const color = colors[teamIndex % colors.length];
                const radius = 5;
                const opacity = 0.7;

                teamData.players.forEach(player => {
                    const rating = currentLeagueDoublesRatingType === 'utr' ? player.utr_doubles : player.usta_dynamic;
                    if (rating) {
                        allLeagueDoublesPoints.push({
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
            const leagueDoublesPointGroups = [];
            allLeagueDoublesPoints.forEach(point => {
                // Find if this point should join an existing group
                let joinedGroup = false;
                for (let group of leagueDoublesPointGroups) {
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
                    leagueDoublesPointGroups.push([point]);
                }
            });

            // Draw dots with jitter for overlapping points
            leagueDoublesPointGroups.forEach(group => {
                group.forEach((point, index) => {
                    let x = xScale(point.position);
                    const y = yScale(point.rating);

                    // If multiple points in group, spread them horizontally
                    if (group.length > 1) {
                        const totalWidth = (group.length - 1) * 12; // 12px between dots
                        const offset = (index * 12) - (totalWidth / 2);
                        x += offset;
                    }

                    // Check if player is promoted (USTA rating > league NTRP)
                    const isPromoted = doublesLeagueNtrpRating && point.player.usta_rating && point.player.usta_rating > doublesLeagueNtrpRating;
                    const strokeStyle = isPromoted ? 'stroke="#000000" stroke-width="2"' : '';

                    svg += `<circle cx="${x}" cy="${y}" r="${point.radius}" fill="${point.color}" opacity="${point.opacity}" ${strokeStyle} class="league-doubles-lineup-dot"
                            data-team="${point.teamData.team_name}"
                            data-player="${point.player.name}"
                            data-player-id="${point.player.id}"
                            data-position="${point.position}"
                            data-utr="${point.player.utr_doubles || 'N/A'}"
                            data-usta="${point.player.usta_dynamic || 'N/A'}"
                            data-usta-rating="${point.player.usta_rating || ''}"
                            style="cursor: pointer;"/>`;
                });
            });

            // Draw legend with clickable team names
            let legendY = margin.top;
            sortedTeamData.forEach((teamData, teamIndex) => {
                const color = colors[teamIndex % colors.length];

                svg += `<rect x="${width - margin.right + 10}" y="${legendY}" width="15" height="15" fill="${color}"/>`;
                svg += `<a href="/teams/${teamData.team_id}" class="legend-team-link"><text x="${width - margin.right + 30}" y="${legendY + 12}" font-size="12" fill="#374151" style="cursor: pointer;" class="hover:underline">${teamData.team_name}</text></a>`;
                legendY += 25;
            });

            svg += '</svg>';
            chartContainer.innerHTML = svg;

            // Add click handler for player dots
            const dots = chartContainer.querySelectorAll('.league-doubles-lineup-dot');
            dots.forEach(dot => {
                dot.addEventListener('click', function() {
                    const playerId = this.dataset.playerId;
                    if (playerId) {
                        window.location.href = `/players/${playerId}`;
                    }
                });

                dot.addEventListener('mouseenter', function(e) {
                    // Increase dot size on hover
                    const currentRadius = parseFloat(this.getAttribute('r'));
                    this.dataset.originalRadius = currentRadius;
                    this.setAttribute('r', currentRadius + 3);

                    const team = this.dataset.team;
                    const player = this.dataset.player;
                    const position = this.dataset.position;
                    const utr = this.dataset.utr;
                    const usta = this.dataset.usta;
                    const ustaRating = parseFloat(this.dataset.ustaRating);

                    // Determine promoted/playing up status
                    let statusIcon = '';
                    if (doublesLeagueNtrpRating && ustaRating) {
                        if (ustaRating > doublesLeagueNtrpRating) {
                            statusIcon = '<span title="Promoted">🏅</span> ';
                        } else if (ustaRating < doublesLeagueNtrpRating) {
                            statusIcon = '<span title="Playing Up">⚔️</span> ';
                        }
                    }

                    const tooltip = document.createElement('div');
                    tooltip.id = 'league-doubles-lineup-tooltip';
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

                    const ratingLine = currentLeagueDoublesRatingType === 'utr'
                        ? `<div>UTR Doubles: ${utr}</div>`
                        : `<div>UTR Doubles: ${utr}</div><div>USTA: ${usta}</div>`;

                    tooltip.innerHTML = `
                        <div style="font-weight: bold;">${statusIcon}${player}</div>
                        <div>${team} - #${position}</div>
                        ${ratingLine}
                    `;
                    document.body.appendChild(tooltip);
                });

                dot.addEventListener('mouseleave', function() {
                    // Restore original dot size
                    const originalRadius = this.dataset.originalRadius;
                    if (originalRadius) {
                        this.setAttribute('r', originalRadius);
                    }

                    const tooltip = document.getElementById('league-doubles-lineup-tooltip');
                    if (tooltip) {
                        tooltip.remove();
                    }
                });

                dot.addEventListener('mousemove', function(e) {
                    const tooltip = document.getElementById('league-doubles-lineup-tooltip');
                    if (tooltip) {
                        tooltip.style.left = e.clientX + 10 + 'px';
                        tooltip.style.top = e.clientY + 10 + 'px';
                    }
                });
            });

            // Add hover tooltips for doubles average lines
            const doublesAvgLines = chartContainer.querySelectorAll('.league-doubles-avg-line');
            doublesAvgLines.forEach(line => {
                line.addEventListener('mouseenter', function(e) {
                    const pos = this.dataset.pos;
                    const avg = this.dataset.avg;

                    const tooltip = document.createElement('div');
                    tooltip.id = 'league-doubles-avg-line-tooltip';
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
                    tooltip.innerHTML = `<div style="font-weight: bold;">Doubles #${pos} League Average</div><div>${avg}</div>`;
                    document.body.appendChild(tooltip);
                });

                line.addEventListener('mouseleave', function() {
                    const tooltip = document.getElementById('league-doubles-avg-line-tooltip');
                    if (tooltip) tooltip.remove();
                });

                line.addEventListener('mousemove', function(e) {
                    const tooltip = document.getElementById('league-doubles-avg-line-tooltip');
                    if (tooltip) {
                        tooltip.style.left = e.clientX + 10 + 'px';
                        tooltip.style.top = e.clientY + 10 + 'px';
                    }
                });

                line.addEventListener('click', function() {
                    const url = this.dataset.url;
                    if (url) window.location.href = url;
                });
            });
        }

        // Toggle buttons
        const toggleLeagueDoublesUTR = document.getElementById('toggleLeagueDoublesUTR');
        const toggleLeagueDoublesUSTA = document.getElementById('toggleLeagueDoublesUSTA');
        const leagueDoublesVerifiedOnlyFilter = document.getElementById('leagueDoublesVerifiedOnlyFilter');

        if (toggleLeagueDoublesUTR && toggleLeagueDoublesUSTA) {
            toggleLeagueDoublesUTR.addEventListener('click', function() {
                currentLeagueDoublesRatingType = 'utr';
                toggleLeagueDoublesUTR.classList.remove('bg-gray-300', 'text-gray-700');
                toggleLeagueDoublesUTR.classList.add('bg-blue-500', 'text-white');
                toggleLeagueDoublesUSTA.classList.remove('bg-blue-500', 'text-white');
                toggleLeagueDoublesUSTA.classList.add('bg-gray-300', 'text-gray-700');
                renderLeagueDoublesLineupChart();
            });

            toggleLeagueDoublesUSTA.addEventListener('click', function() {
                currentLeagueDoublesRatingType = 'usta';
                toggleLeagueDoublesUSTA.classList.remove('bg-gray-300', 'text-gray-700');
                toggleLeagueDoublesUSTA.classList.add('bg-blue-500', 'text-white');
                toggleLeagueDoublesUTR.classList.remove('bg-blue-500', 'text-white');
                toggleLeagueDoublesUTR.classList.add('bg-gray-300', 'text-gray-700');
                renderLeagueDoublesLineupChart();
            });
        }

        // Verified filter checkbox
        if (leagueDoublesVerifiedOnlyFilter) {
            leagueDoublesVerifiedOnlyFilter.addEventListener('change', function() {
                leagueDoublesVerifiedOnlyEnabled = this.checked;
                renderLeagueDoublesLineupChart();
            });
        }

        // Initial render
        renderLeagueDoublesLineupChart();

        // Re-render on window resize
        window.addEventListener('resize', renderLeagueDoublesLineupChart);
    @endif

    // Mobile filter functionality
    (function () {
        const inputMobile = document.getElementById('playerSearchMobile');
        const inputDesktop = document.getElementById('playerSearch');
        const mobileSortField = document.getElementById('mobileSortField');
        const mobileSortDirection = document.getElementById('mobileSortDirection');
        const filterPromotedMobile = document.getElementById('filterPromotedMobile');
        const filterPlayingUpMobile = document.getElementById('filterPlayingUpMobile');
        const filterSinglesReliableMobile = document.getElementById('filterSinglesReliableMobile');
        const filterDoublesReliableMobile = document.getElementById('filterDoublesReliableMobile');
        const clearFiltersMobile = document.getElementById('clearFiltersMobile');

        // Sync mobile and desktop search inputs
        if (inputMobile && inputDesktop) {
            inputMobile.addEventListener('input', function() {
                inputDesktop.value = this.value;
                if (window.applyFilters) window.applyFilters();
            });
        }

        // Mobile sort controls
        if (mobileSortField) {
            mobileSortField.addEventListener('change', function() {
                const url = new URL(window.location);
                url.searchParams.set('sort', this.value);
                url.hash = 'players';
                window.location = url;
            });
        }

        if (mobileSortDirection) {
            mobileSortDirection.addEventListener('click', function() {
                const currentDirection = this.getAttribute('data-direction');
                const newDirection = currentDirection === 'asc' ? 'desc' : 'asc';
                const url = new URL(window.location);
                url.searchParams.set('direction', newDirection);
                url.hash = 'players';
                window.location = url;
            });
        }

        // Mobile filter buttons
        if (filterPromotedMobile) {
            filterPromotedMobile.addEventListener('click', function() {
                const url = new URL(window.location);
                const currentValue = url.searchParams.get('promoted');
                if (currentValue === '1') {
                    url.searchParams.delete('promoted');
                } else {
                    url.searchParams.set('promoted', '1');
                }
                url.hash = 'players';
                window.location = url;
            });
        }

        if (filterPlayingUpMobile) {
            filterPlayingUpMobile.addEventListener('click', function() {
                const url = new URL(window.location);
                const currentValue = url.searchParams.get('playing_up');
                if (currentValue === '1') {
                    url.searchParams.delete('playing_up');
                } else {
                    url.searchParams.set('playing_up', '1');
                }
                url.hash = 'players';
                window.location = url;
            });
        }

        if (filterSinglesReliableMobile) {
            filterSinglesReliableMobile.addEventListener('click', function() {
                const url = new URL(window.location);
                const currentValue = url.searchParams.get('singles_verified');
                if (currentValue === '1') {
                    url.searchParams.delete('singles_verified');
                } else {
                    url.searchParams.set('singles_verified', '1');
                }
                url.hash = 'players';
                window.location = url;
            });
        }

        if (filterDoublesReliableMobile) {
            filterDoublesReliableMobile.addEventListener('click', function() {
                const url = new URL(window.location);
                const currentValue = url.searchParams.get('doubles_verified');
                if (currentValue === '1') {
                    url.searchParams.delete('doubles_verified');
                } else {
                    url.searchParams.set('doubles_verified', '1');
                }
                url.hash = 'players';
                window.location = url;
            });
        }

        // Mobile clear filters
        if (clearFiltersMobile) {
            clearFiltersMobile.addEventListener('click', function() {
                if (inputMobile) inputMobile.value = '';
                if (inputDesktop) inputDesktop.value = '';

                const url = new URL(window.location);
                url.searchParams.delete('search');
                url.searchParams.delete('singles_verified');
                url.searchParams.delete('doubles_verified');
                url.searchParams.delete('promoted');
                url.searchParams.delete('playing_up');
                url.hash = 'players';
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

    // Close modal when clicking outside
    document.addEventListener('click', function(e) {
        const modal = document.getElementById('playerLinksModal');
        if (modal && e.target === modal) {
            closePlayerLinksModal();
        }
    });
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

<!-- Back to Top Button -->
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
