<x-app-layout title="Review venues">
    <div class="page-wrap page-stack py-8">
        <header>
            <h1 class="font-display text-3xl font-normal uppercase leading-none text-ink">Venues</h1>
            <p class="mt-2 text-base text-ink-muted">Show or hide a court. Check Google from here.</p>
        </header>

        <section class="rounded-card border border-line bg-white px-4 py-4" aria-label="Google">
            <h2 class="text-base font-bold text-ink">Google</h2>
            <ul class="mt-3 space-y-1 text-sm text-ink">
                <li>Places key: {{ $placesKeyLine }}</li>
                <li>Map key: {{ $mapKeyLine }}</li>
                <li>{{ $visibleCount }} on the map · {{ $hiddenCount }} hidden</li>
                <li>
                    Last import:
                    @if ($report)
                        {{ \Illuminate\Support\Carbon::parse($report['at'])->timezone(config('app.timezone'))->format('j M Y, H:i') }}
                        · {{ $report['saved'] }} saved
                        · {{ $report['failed'] }} failed
                    @else
                        No import yet.
                    @endif
                </li>
            </ul>

            @if (is_array($testResult))
                @php
                    $testOk = is_int($testResult['status'] ?? null)
                        && $testResult['status'] >= 200
                        && $testResult['status'] < 300
                        && ($testResult['message'] ?? null) === null;
                @endphp
                <div @class([
                    'mt-4 rounded-card border px-4 py-3 text-sm font-semibold',
                    'border-success/30 bg-success-soft text-success' => $testOk,
                    'border-danger/30 bg-danger-soft text-danger' => ! $testOk,
                ]) role="{{ $testOk ? 'status' : 'alert' }}">
                    @if ($testOk)
                        HTTP {{ $testResult['status'] }} · {{ $testResult['places'] }} {{ (int) $testResult['places'] === 1 ? 'place' : 'places' }}
                    @else
                        HTTP {{ $testResult['status'] ?? 'none' }}
                        @if (filled($testResult['google_status'] ?? null)) · {{ $testResult['google_status'] }} @endif
                        @if (filled($testResult['reason'] ?? null)) · {{ $testResult['reason'] }} @endif
                        @if (filled($testResult['message'] ?? null)) · {{ $testResult['message'] }} @endif
                    @endif
                </div>
            @endif

            @if ($importResult)
                <div @class([
                    'mt-4 rounded-card border px-4 py-3 text-sm font-semibold',
                    'border-success/30 bg-success-soft text-success' => $importResult['failed'] === 0,
                    'border-danger/30 bg-danger-soft text-danger' => $importResult['failed'] > 0,
                ]) role="{{ $importResult['failed'] === 0 ? 'status' : 'alert' }}">
                    {{ $importResult['failed'] === 0 ? 'Import finished.' : 'Some searches failed.' }}
                </div>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="text-ink-muted">
                                <th class="py-2 pr-3 font-bold">Search</th>
                                <th class="py-2 pr-3 font-bold">Result</th>
                                <th class="py-2 pr-3 font-bold">HTTP</th>
                                <th class="py-2 pr-3 font-bold">Google</th>
                                <th class="py-2 pr-3 font-bold">Saved</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($importResult['queries'] as $query)
                                <tr class="border-t border-line">
                                    <td class="py-2 pr-3 font-semibold text-ink">{{ $query['query'] ?? '' }}</td>
                                    <td class="py-2 pr-3">{{ ($query['ok'] ?? false) ? 'Ok' : ($query['message'] ?? 'Failed') }}</td>
                                    <td class="py-2 pr-3">{{ $query['status'] ?? '—' }}</td>
                                    <td class="py-2 pr-3">{{ collect([$query['google_status'] ?? null, $query['reason'] ?? null])->filter()->implode(' · ') ?: '—' }}</td>
                                    <td class="py-2 pr-3">{{ $query['saved'] ?? 0 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <form method="POST" action="{{ route('admin.venues.test') }}">
                    @csrf
                    <x-ui.button type="submit">Test Google</x-ui.button>
                </form>
                <form method="POST" action="{{ route('admin.venues.import') }}">
                    @csrf
                    <x-ui.button type="submit" variant="secondary">Import now</x-ui.button>
                </form>
            </div>
        </section>

        @if ($venues->isEmpty())
            <p class="text-base text-ink-muted">No venues imported yet.</p>
        @else
            <ul class="space-y-3">
                @foreach ($venues as $venue)
                    <li class="flex flex-wrap items-center justify-between gap-3 rounded-card border border-line bg-white px-4 py-3">
                        <div class="min-w-0">
                            <p class="text-base font-bold text-ink">{{ $venue->name }}</p>
                            <p class="text-sm text-ink-muted">{{ implode(' · ', $venue->sportLabels()) }} · {{ $venue->is_visible ? 'On the map' : 'Hidden' }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.venues.update', $venue) }}" class="w-36">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="is_visible" value="{{ $venue->is_visible ? '0' : '1' }}">
                            <x-ui.button type="submit" variant="secondary">{{ $venue->is_visible ? 'Hide' : 'Show' }}</x-ui.button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-app-layout>
