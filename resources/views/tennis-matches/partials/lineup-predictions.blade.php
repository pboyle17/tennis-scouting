{{--
    Most likely lineup (court history) vs best lineup (UTR or USTA, switchable) for one or two teams.
    Expects $lineupTeams: [['name' => string, 'lineups' => LineupPredictor::forTeam() output,
        // optional: shows the availability panel for this match
        'team' => Team (roster loaded), 'availability' => ['match' => TennisMatch, 'unavailable_ids' => int[]]], ...]
--}}
@php
    $lineupSectionId = 'lineups-' . substr(md5(json_encode(array_column($lineupTeams, 'name'))), 0, 8);
    $hasLineups = collect($lineupTeams)->contains(fn($t) => collect($t['lineups'])->flatten(1)->contains(fn($row) => !empty($row['players'])));
@endphp
@if($hasLineups)
    <div id="{{ $lineupSectionId }}" class="lineup-predictions bg-white rounded-lg shadow-lg overflow-hidden mb-6 {{ count($lineupTeams) === 1 ? 'max-w-4xl mx-auto' : '' }}">
        <div class="bg-gray-50 border-b border-gray-200 px-6 py-3 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-gray-800">Projected Lineups</h2>
                <p class="text-sm text-gray-500 mt-1">
                    <strong>Most likely</strong> follows who has played each court position most often, using the current roster.
                    <strong>Best</strong> picks the highest-rated players and puts the strongest at #1.
                </p>
            </div>
            <div class="flex space-x-2" role="group" aria-label="Rating">
                <button type="button" data-basis-button="utr" class="px-4 py-2 bg-blue-500 text-white rounded text-sm font-semibold">UTR</button>
                <button type="button" data-basis-button="usta" class="px-4 py-2 bg-gray-300 text-gray-700 rounded text-sm font-semibold">USTA</button>
            </div>
        </div>

        <div class="p-4 md:p-6 grid grid-cols-1 {{ count($lineupTeams) > 1 ? 'md:grid-cols-2' : '' }} gap-6">
            @foreach($lineupTeams as $lineupTeam)
                @php $lineups = $lineupTeam['lineups']; @endphp
                <div class="space-y-6">
                    <h3 class="text-md font-semibold text-gray-800">{{ $lineupTeam['name'] }}</h3>

                    @if(!empty($lineupTeam['availability']))
                        @php
                            $availabilityMatch = $lineupTeam['availability']['match'];
                            $unavailableIds = $lineupTeam['availability']['unavailable_ids'];
                            $rosterPlayers = $lineupTeam['team']->players->sortBy(fn($p) => mb_strtolower($p->first_name . ' ' . $p->last_name));
                            $unavailableCount = $rosterPlayers->filter(fn($p) => in_array($p->id, $unavailableIds))->count();
                        @endphp
                        <details class="text-sm border border-gray-200 rounded" style="margin: 1rem 0 1.5rem;" data-availability-panel data-url="{{ route('tennis-matches.setAvailability', $availabilityMatch->id) }}" data-team-id="{{ $lineupTeam['team']->id }}" @if($unavailableCount) open @endif>
                            <summary class="cursor-pointer select-none px-3 py-2 text-gray-700 font-medium">
                                Availability for this match
                                <span class="text-xs font-normal {{ $unavailableCount ? 'text-red-600' : 'text-gray-400' }}">
                                    ({{ $unavailableCount ? $unavailableCount . ' out' : 'everyone available' }})
                                </span>
                            </summary>
                            <div class="px-3 pb-3 pt-1">
                                <p class="text-xs text-gray-500 mb-2">Uncheck players who can't play this match, then press Update. They stay on the roster but are left out of the lineups above.</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-1">
                                    @foreach($rosterPlayers as $rp)
                                        @php $out = in_array($rp->id, $unavailableIds); @endphp
                                        <label class="flex items-center space-x-2 cursor-pointer">
                                            <input type="checkbox" class="rounded text-blue-600 focus:ring-blue-500" value="{{ $rp->id }}" data-availability-box @checked(!$out)>
                                            <span class="{{ $out ? 'text-gray-400 line-through' : 'text-gray-700' }}">{{ $rp->first_name }} {{ $rp->last_name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <div class="mt-3 flex items-center space-x-3">
                                    <button type="button" data-availability-save disabled class="px-3 py-1 text-xs font-medium rounded bg-blue-600 text-white disabled:opacity-40 disabled:cursor-not-allowed">Update</button>
                                    <span class="text-xs text-red-600" data-availability-error></span>
                                </div>
                            </div>
                        </details>
                    @endif

                    {{-- kind: likely (history) or best (one table per rating basis, toggled by the buttons) --}}
                    @foreach([['likely', null], ['best_utr', 'utr'], ['best_usta', 'usta']] as [$kind, $basis])
                        @php
                            $rows = $lineups[$kind];
                            $title = $kind === 'likely' ? 'Most likely (history)' : 'Best by ' . ($basis === 'utr' ? 'UTR' : 'USTA dynamic rating');
                            $filled = collect($rows)->contains(fn($r) => !empty($r['players']));
                        @endphp
                        <div @if($basis) data-basis-view="{{ $basis }}" @endif @class(['hidden' => $basis === 'usta'])>
                            <h4 class="text-xs font-semibold text-gray-600 uppercase mb-1">{{ $title }}</h4>
                            @if($filled)
                                <table class="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Court</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Player(s)</th>
                                            @if($kind === 'likely')
                                                <th class="px-3 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Played here</th>
                                                <th class="px-3 py-2 text-center text-xs font-semibold text-gray-600 uppercase"><span data-basis-view="utr">UTR</span><span data-basis-view="usta" class="hidden">USTA</span></th>
                                            @else
                                                <th class="px-3 py-2 text-center text-xs font-semibold text-gray-600 uppercase">{{ $basis === 'utr' ? 'UTR' : 'USTA' }}</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($rows as $row)
                                            <tr class="border-t border-gray-200">
                                                <td class="px-3 py-2 text-gray-700 whitespace-nowrap">{{ ucfirst($row['court_type']) }} #{{ $row['court_number'] }}</td>
                                                <td class="px-3 py-2 text-gray-700">
                                                    @forelse($row['players'] as $idx => $p)
                                                        @if($idx > 0) / @endif
                                                        <a href="{{ route('players.show', $p['id']) }}" class="text-blue-600 hover:underline">{{ $p['name'] }}</a>
                                                        @if($kind === 'likely')
                                                            <span data-basis-view="utr" class="text-gray-400">({{ $p['utr'] ? number_format($p['utr'], 2) : '-' }})</span><span data-basis-view="usta" class="text-gray-400 hidden">({{ $p['usta'] ? number_format($p['usta'], 2) : '-' }})</span>
                                                        @else
                                                            <span class="text-gray-400">({{ number_format($p[$basis], 2) }})</span>
                                                        @endif
                                                    @empty
                                                        <span class="text-gray-400">{{ $kind === 'likely' ? 'No history' : 'Not enough rated players' }}</span>
                                                    @endforelse
                                                </td>
                                                @if($kind === 'likely')
                                                    <td class="px-3 py-2 text-center text-gray-700 whitespace-nowrap">
                                                        {{ !empty($row['players']) ? $row['appearances'] . ' of ' . $row['history_total'] : '-' }}
                                                    </td>
                                                    <td class="px-3 py-2 text-center text-gray-700 whitespace-nowrap">
                                                        <span data-basis-view="utr">{{ $row['rating_utr'] !== null ? number_format($row['rating_utr'], 2) : '-' }}</span><span data-basis-view="usta" class="hidden">{{ $row['rating_usta'] !== null ? number_format($row['rating_usta'], 2) : '-' }}</span>
                                                    </td>
                                                @else
                                                    <td class="px-3 py-2 text-center text-gray-700 whitespace-nowrap">
                                                        {{ $row['rating'] !== null ? number_format($row['rating'], 2) : '-' }}
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <p class="text-gray-500 text-sm">
                                    {{ $kind === 'likely' ? 'No court history for the current roster yet.' : 'No ' . ($basis === 'utr' ? 'UTR' : 'USTA') . ' ratings available for this roster.' }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>

    <script>
        (function () {
            const section = document.getElementById(@json($lineupSectionId));
            const storageKey = 'lineupRatingBasis';

            function show(basis) {
                section.querySelectorAll('[data-basis-view]').forEach(el => el.classList.toggle('hidden', el.dataset.basisView !== basis));
                section.querySelectorAll('[data-basis-button]').forEach(btn => {
                    const active = btn.dataset.basisButton === basis;
                    btn.classList.toggle('bg-blue-500', active);
                    btn.classList.toggle('text-white', active);
                    btn.classList.toggle('bg-gray-300', !active);
                    btn.classList.toggle('text-gray-700', !active);
                });
                try { localStorage.setItem(storageKey, basis); } catch (e) {}
            }

            section.querySelectorAll('[data-basis-button]').forEach(btn => btn.addEventListener('click', () => show(btn.dataset.basisButton)));

            @if(collect($lineupTeams)->contains(fn($t) => !empty($t['availability'])))
            // Availability: tick/untick any number of players, then one Update saves the panel and reloads
            section.querySelectorAll('[data-availability-panel]').forEach(panel => {
                const boxes = panel.querySelectorAll('[data-availability-box]');
                const button = panel.querySelector('[data-availability-save]');
                const error = panel.querySelector('[data-availability-error]');
                const changed = () => Array.from(boxes).some(b => b.checked !== b.defaultChecked);
                boxes.forEach(b => b.addEventListener('change', () => { button.disabled = !changed(); error.textContent = ''; }));
                button.addEventListener('click', async () => {
                    button.disabled = true;
                    button.textContent = 'Saving...';
                    try {
                        const response = await fetch(panel.dataset.url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            },
                            body: JSON.stringify({
                                team_id: Number(panel.dataset.teamId),
                                unavailable: Array.from(boxes).filter(b => !b.checked).map(b => Number(b.value)),
                            }),
                        });
                        if (!response.ok) throw new Error('HTTP ' + response.status);
                        location.reload();
                    } catch (e) {
                        button.textContent = 'Update';
                        button.disabled = false;
                        error.textContent = 'Could not save: ' + e.message;
                    }
                });
            });
            @endif

            let saved = null;
            try { saved = localStorage.getItem(storageKey); } catch (e) {}
            show(saved === 'usta' ? 'usta' : 'utr');
        })();
    </script>
@endif
