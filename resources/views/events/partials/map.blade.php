@php $src = $event->mapEmbedUrl(); @endphp
@if ($src)
    <div class="map-frame">
        <iframe
            class="map-embed"
            src="{{ $src }}"
            title="Map of {{ $event->place_name ?: $event->location }}"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
        ></iframe>
    </div>
    <p class="map-foot">
        <a href="{{ $event->mapDirectionsUrl() }}" target="_blank" rel="noopener noreferrer">Directions</a>
    </p>
@endif
