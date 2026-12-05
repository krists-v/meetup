@if ($proTournaments->isNotEmpty() || $rankingsMen->isNotEmpty() || $rankingsWomen->isNotEmpty())
    <section class="space-y-4" aria-labelledby="pro-padel-heading">
        <h2 id="pro-padel-heading" class="font-display text-3xl font-normal uppercase leading-none tracking-tight text-ink">Pro padel this week</h2>
        <div @class(['pro-grid', 'is-single' => $proTournaments->isEmpty() || ($rankingsMen->isEmpty() && $rankingsWomen->isEmpty())])>
            @if ($proTournaments->isNotEmpty())
                <article class="pro-card">
                    <h3 class="font-display text-2xl font-normal uppercase leading-none text-ink">Tournaments</h3>
                    <ul class="pro-rows">
                        @foreach ($proTournaments as $tournament)
                            <li class="pro-row">
                                <div class="min-w-0">
                                    <p class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-bold text-ink-muted">{{ $tournament->dateLabel() }}</span>
                                        @if ($tournament->is_live)
                                            <span class="pro-live">LIVE</span>
                                        @endif
                                        @if ($tournament->tierLabel())
                                            <span class="text-sm font-bold text-ink-muted">{{ $tournament->tierLabel() }}</span>
                                        @endif
                                    </p>
                                    <p class="mt-1 text-lg font-bold leading-tight text-ink">{{ $tournament->title }}</p>
                                    @if ($tournament->city || $tournament->venue)
                                        <p class="mt-1 flex items-center gap-2 text-base text-ink">
                                            <x-ui.icon name="map-pin" class="h-5 w-5 shrink-0 text-ink-faint" />
                                            <span>{{ collect([$tournament->city, $tournament->venue])->filter()->implode(' · ') }}</span>
                                        </p>
                                    @endif
                                </div>
                                @if ($tournament->url)
                                    <a class="pro-out" href="{{ $tournament->url }}" target="_blank" rel="noopener">{{ $tournament->outboundLabel() }}</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endif

            @if ($rankingsMen->isNotEmpty() || $rankingsWomen->isNotEmpty())
                <article class="pro-card" x-data="{ gender: '{{ $rankingsMen->isNotEmpty() ? 'men' : 'women' }}' }">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="font-display text-2xl font-normal uppercase leading-none text-ink">World ranking</h3>
                        <div class="segment" role="group" aria-label="Men or women">
                            @if ($rankingsMen->isNotEmpty())
                                <button type="button" class="choice-pill" :class="gender === 'men' ? 'is-selected' : ''" :aria-pressed="(gender === 'men').toString()" @click="gender = 'men'">Men</button>
                            @endif
                            @if ($rankingsWomen->isNotEmpty())
                                <button type="button" class="choice-pill" :class="gender === 'women' ? 'is-selected' : ''" :aria-pressed="(gender === 'women').toString()" @click="gender = 'women'">Women</button>
                            @endif
                        </div>
                    </div>
                    @foreach (['men' => $rankingsMen, 'women' => $rankingsWomen] as $gender => $rows)
                        @if ($rows->isNotEmpty())
                            <ol class="pro-ranks" x-show="gender === '{{ $gender }}'" @if ($gender !== ($rankingsMen->isNotEmpty() ? 'men' : 'women')) x-cloak @endif>
                                @foreach ($rows as $row)
                                    <li>
                                        <span class="pro-rank">{{ $row->rank }}</span>
                                        <span class="min-w-0">
                                            <span class="block truncate font-bold text-ink">{{ $row->player_name }}</span>
                                            @if ($row->country)
                                                <span class="text-sm text-ink-muted">{{ $row->country }}</span>
                                            @endif
                                        </span>
                                        <span class="text-end">
                                            @if ($row->points !== null)
                                                <span class="block font-bold text-ink">{{ number_format($row->points) }}</span>
                                            @endif
                                            @if ($row->movement > 0)
                                                <span class="text-sm font-bold text-ink">▲ {{ $row->movement }}</span>
                                            @elseif ($row->movement < 0)
                                                <span class="text-sm font-bold text-ink">▼ {{ abs($row->movement) }}</span>
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    @endforeach
                </article>
            @endif
        </div>
    </section>
@endif

<p class="text-sm text-ink-muted"><a class="font-bold text-ink underline decoration-line underline-offset-2" href="https://padelapi.org" target="_blank" rel="noopener">Data: padelapi.org</a></p>

<section class="pro-cta" aria-label="Play padel in Riga">
    <div>
        <h2>Play padel in Riga this week</h2>
        <p>{{ $openPadelCount === 0 ? 'No open games yet' : $openPadelCount.' '.($openPadelCount === 1 ? 'open game' : 'open games') }}</p>
    </div>
    <a href="{{ route('games.index', ['sport' => 'padel']) }}">Find a game</a>
</section>
