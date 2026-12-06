<article class="event-card">
    <a class="game-photo" href="{{ route('community-events.show', $event) }}" aria-label="View {{ $event->title }}">
        <img src="{{ $event->coverUrl() }}" alt="" width="640" height="220">
        <x-ui.image-pill :label="$event->sportLabel()" />
        <span class="event-type-pill">{{ $event->typeLabel() }}</span>
    </a>
    <div class="game-info">
        <div class="game-date">{{ $event->whenLabel() }}</div>
        <a href="{{ route('community-events.show', $event) }}"><h3>{{ $event->title }}</h3></a>
        @if ($event->placeLabel())
            @if ($event->mapUrl())
                <a class="game-place" href="{{ $event->mapUrl() }}" target="_blank" rel="noopener noreferrer">
                    <x-ui.icon name="map-pin" class="h-4 w-4" />
                    <span class="truncate">{{ $event->placeLabel() }}</span>
                </a>
            @else
                <p class="game-place">
                    <x-ui.icon name="map-pin" class="h-4 w-4" />
                    <span class="truncate">{{ $event->placeLabel() }}</span>
                </p>
            @endif
        @endif
        <p class="mt-2 flex min-w-0 items-center gap-2 text-sm font-bold text-ink">
            @if ($event->organizer->topBadge())
                <x-ui.award :badge="$event->organizer->topBadge()" mini />
            @endif
            <span class="truncate">{{ $event->organizer->name }}</span>
            @if ($event->price)
                <span class="price-note ms-auto">{{ $event->price }}</span>
            @endif
        </p>
    </div>
</article>
