<x-app-layout title="Review venues">
    <div class="page-wrap page-stack py-8">
        <header>
            <h1 class="font-display text-3xl font-normal uppercase leading-none text-ink">Venues</h1>
            <p class="mt-2 text-base text-ink-muted">Show or hide a court.</p>
        </header>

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
