<section class="space-y-3" aria-labelledby="board-{{ \Illuminate\Support\Str::slug($heading) }}">
    <h2 id="board-{{ \Illuminate\Support\Str::slug($heading) }}" class="font-display text-3xl font-normal uppercase leading-none text-ink">{{ $heading }}</h2>
    <x-ui.card class="space-y-2">
        @forelse ($rows as $index => $row)
            <div class="flex items-baseline justify-between gap-3 border-b border-line py-2 last:border-0">
                <p class="min-w-0 truncate text-base font-extrabold text-ink">{{ $index + 1 }}. {{ $row->name }}</p>
                <p class="shrink-0 text-sm font-bold text-ink-muted">{{ (int) $row->total }} {{ $unit }}</p>
            </div>
        @empty
            <p class="text-base text-ink-muted">{{ $empty }}</p>
        @endforelse
        @if ($yours)
            <p class="pt-1 text-base font-extrabold text-ink">You are #{{ $yours['rank'] }} · {{ $yours['total'] }} {{ $unit }}</p>
        @endif
    </x-ui.card>
</section>
