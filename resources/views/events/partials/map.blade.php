@if ($event->place_lat !== null && $event->place_lng !== null)
    <div class="osm-wrap">
        <div
            class="osm-map"
            data-map
            data-lat="{{ $event->place_lat }}"
            data-lng="{{ $event->place_lng }}"
            role="img"
            aria-label="Map of {{ $event->place_name ?: $event->location }}"
        ></div>
        <div class="osm-foot">
            <a href="{{ $event->mapUrl() }}" target="_blank" rel="noopener noreferrer">Directions</a>
            <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>
        </div>
    </div>
@endif
