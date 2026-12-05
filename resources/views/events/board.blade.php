<x-app-layout title="Events" description="Padel on this week, and a game in Riga if you want one.">
    <div class="page-wrap page-stack pt-8">
        <h1 class="font-display text-5xl font-normal uppercase leading-none tracking-tight text-ink">Events</h1>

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
