<x-app-layout title="Events" description="Pro padel tournaments and rankings.">
    <x-ui.page-band
        eyebrow="PRO PADEL"
        title="Events"
        subtitle="Pro padel tournaments and rankings."
        photo="padel.webp"
        sticker="WATCH|THIS"
    />

    <div class="page-wrap page-stack">
        @if ($hasProData)
            @include('partials.pro-padel')

            @if ($laterTournaments->isNotEmpty())
                <section class="space-y-4" aria-labelledby="later-padel-heading">
                    <h2 id="later-padel-heading" class="font-display text-3xl font-normal uppercase leading-none tracking-tight text-ink">Coming up</h2>
                    <ul class="pro-list">
                        @foreach ($laterTournaments as $tournament)
                            <li>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-ink-muted">{{ $tournament->dateLabel() }}@if ($tournament->city) · {{ $tournament->city }}@endif</p>
                                    <p class="text-lg font-bold text-ink">{{ $tournament->title }}</p>
                                </div>
                                @if ($tournament->url)
                                    <a class="pro-out" href="{{ $tournament->url }}" target="_blank" rel="noopener">{{ $tournament->outboundLabel() }}</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @else
            <p class="text-lg text-ink-muted">No pro padel on yet. <a class="font-bold text-ink underline decoration-line underline-offset-2" href="{{ route('games.index') }}">See what's on</a> near you.</p>
        @endif
    </div>
</x-app-layout>
