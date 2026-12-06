<x-app-layout title="This month" description="Who played, who hosted, and where the games were. Riga time.">
    <x-ui.page-band
        eyebrow="RIGA TIME"
        title="{{ $month->format('F Y') }}"
        subtitle="Games that already happened. It resets on the 1st."
        photo="volleyball.webp"
        short
    />

    <div class="page-wrap page-stack">
        @include('leaderboard.partials.list', [
            'heading' => 'Most games played',
            'rows' => $played,
            'empty' => 'No games counted yet this month.',
            'unit' => 'games',
            'yours' => $you['played'] ?? null,
        ])

        @include('leaderboard.partials.list', [
            'heading' => 'Top host',
            'rows' => $hosts,
            'empty' => 'No hosted games yet this month.',
            'unit' => 'hosted',
            'yours' => $you['hosts'] ?? null,
        ])

        <section class="space-y-3" aria-labelledby="board-venues">
            <h2 id="board-venues" class="font-display text-3xl font-normal uppercase leading-none text-ink">Most active venue</h2>
            <x-ui.card class="space-y-2">
                @forelse ($venues as $index => $row)
                    <div class="flex items-center justify-between gap-3 border-b border-line py-2 last:border-0">
                        <p class="flex min-w-0 items-center gap-2 text-base font-extrabold text-ink">
                            @include('leaderboard.partials.rank', ['index' => $index])
                            <span class="truncate">{{ $row->location }}</span>
                        </p>
                        <p class="shrink-0 text-sm font-bold text-ink-muted">{{ (int) $row->total }} {{ (int) $row->total === 1 ? 'game' : 'games' }}</p>
                    </div>
                @empty
                    <p class="text-base text-ink-muted">No venues yet this month.</p>
                @endforelse
            </x-ui.card>
        </section>

        <x-ui.card class="space-y-2">
            <h2 class="font-display text-2xl font-normal uppercase text-ink">Last month</h2>
            @if ($previous['played'] || $previous['host'] || $previous['venue'])
                <p class="text-base text-ink">Champions · {{ $previous['label'] }}</p>
                @if ($previous['played'])
                    <p class="flex items-center gap-2 text-base text-ink"><x-ui.award :badge="['name' => 'Champion · '.$previous['label'], 'tier' => 'champion', 'icon' => 'trophy', 'earned' => true]" mini /> Most games played: {{ $previous['played']->name }}</p>
                @endif
                @if ($previous['host'])
                    <p class="flex items-center gap-2 text-base text-ink"><x-ui.award :badge="['name' => 'Champion · '.$previous['label'], 'tier' => 'champion', 'icon' => 'trophy', 'earned' => true]" mini /> Top host: {{ $previous['host']->name }}</p>
                @endif
                @if ($previous['venue'])
                    <p class="flex items-center gap-2 text-base text-ink"><x-ui.award :badge="['name' => 'Champion · '.$previous['label'], 'tier' => 'champion', 'icon' => 'trophy', 'earned' => true]" mini /> Most active venue: {{ $previous['venue'] }}@if ($previous['venue_player']) · {{ $previous['venue_player']->name }}@endif</p>
                @endif
            @else
                <p class="text-base text-ink-muted">No champions yet.</p>
            @endif
            <a class="inline-block text-base font-bold text-ink underline underline-offset-2" href="{{ route('badges') }}">How badges work</a>
        </x-ui.card>
    </div>
</x-app-layout>
