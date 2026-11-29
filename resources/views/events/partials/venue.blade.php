@if (filled($event->place_id))
    <details @class(['venue-fold', 'mt-6' => $spaced ?? false])>
        <summary class="venue-summary">
            <x-ui.icon name="map-pin" class="h-5 w-5 shrink-0 text-orange" />
            <span class="min-w-0 truncate">{{ $event->place_name }}@if (filled($event->place_address)), {{ $event->place_address }}@endif</span>
        </summary>
        <div class="venue-body">
        <x-ui.info-row variant="place" :href="$event->mapUrl()">
            {{ $event->place_name }}@if (filled($event->place_address))<span class="text-ink-muted">, {{ $event->place_address }}</span>@endif
        </x-ui.info-row>
        @include('events.partials.map')
        @if ($event->place_rating !== null)
            <p class="flex items-center gap-2 text-base text-ink">
                <span class="flex" aria-hidden="true">
                    @for ($star = 1; $star <= 5; $star++)
                        <x-ui.icon name="star" @class(['h-4 w-4', 'text-ink' => $star <= (int) round((float) $event->place_rating), 'text-ink-faint' => $star > (int) round((float) $event->place_rating)]) />
                    @endfor
                </span>
                <span>
                    {{ number_format((float) $event->place_rating, 1) }}
                    @if ($event->place_rating_count)
                        <span class="text-ink-muted">· {{ $event->place_rating_count }}</span>
                    @endif
                </span>
            </p>
        @endif
        @if ($hours = $event->todayHours())
            <x-ui.info-row variant="time">{{ $hours }}</x-ui.info-row>
        @endif
        <div @class(['grid gap-2', 'grid-cols-2' => filled($event->place_website)])>
            <x-ui.button variant="secondary" :href="$event->mapUrl()" target="_blank" rel="noopener noreferrer">Directions</x-ui.button>
            @if (filled($event->place_website))
                <x-ui.button variant="secondary" :href="$event->place_website" target="_blank" rel="noopener noreferrer">Website</x-ui.button>
            @endif
        </div>
        <p class="text-sm text-ink-faint">Powered by Google</p>
        </div>
    </details>
@endif
