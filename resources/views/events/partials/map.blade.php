@if ($src = $event->mapEmbedUrl())
    <a href="{{ $event->mapUrl() }}" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-2xl" aria-label="Map of {{ $event->place_name ?: $event->location }}">
        <iframe
            src="{{ $src }}"
            title="Map of {{ $event->place_name ?: $event->location }}"
            class="pointer-events-none h-[180px] w-full border-0 sm:h-[220px]"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
        ></iframe>
    </a>
@endif
