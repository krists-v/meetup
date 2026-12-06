@props(['event', 'highlight' => false])

@if ($highlight)
    <x-ui.feature-card :event="$event" {{ $attributes }} />
@else
<article style="--vt-name: game-{{ $event->id }}" {{ $attributes->merge(['class' => 'game-card text-ink border-line bg-white shadow-card']) }}>
    <a class="game-photo" href="{{ route('events.show', $event) }}" aria-label="View {{ $event->title }}">
        <img src="{{ $event->photoUrl() }}" alt="" width="640" height="220" />
        <x-ui.image-pill :label="$event->sportLabel()" />
        <x-ui.status-pill :event="$event" />
        <span class="card-arrow" aria-hidden="true"><x-ui.icon name="arrow-up-right" class="h-4 w-4" /></span>
    </a>
    <div class="game-info">
        <div class="game-date">{{ $event->whenLabel() }}</div>
        <a href="{{ route('events.show', $event) }}"><h3>{{ $event->title }}</h3></a>
        <a class="game-place" href="{{ $event->mapUrl() }}" target="_blank" rel="noopener noreferrer">
            <x-ui.icon name="map-pin" class="h-4 w-4" />
            <span class="truncate">{{ $event->location }}</span>
        </a>
        <p class="game-meta">{{ $event->levelLabel() }}</p>
        <x-ui.game-tags :event="$event" class="mt-2" />
        <div class="game-bottom">
            @if ($event->relationLoaded('goingParticipants') && $event->goingParticipants->isNotEmpty())
                <span class="host-avatars" aria-hidden="true">
                    @foreach ($event->goingParticipants->take(3) as $player)
                        <x-ui.avatar :name="$player->name" :user="$player" size="meta" />
                    @endforeach
                </span>
            @endif
            <span class="going">{{ $event->playersLabel() }}</span>
            @if ($event->priceLabel())
                <span class="price-note">{{ $event->priceLabel() }}</span>
            @endif
            <a class="join-button bg-orange" href="{{ route('events.show', $event) }}">I'm in <x-ui.icon name="arrow-right" class="h-3.5 w-3.5" /></a>
        </div>
        <p class="mt-2 flex min-w-0 items-center gap-2 text-sm font-bold text-ink">
            @if ($event->creator->topBadge())
                <x-ui.award :badge="$event->creator->topBadge()" mini />
            @endif
            <span class="truncate">{{ $event->hostShowUpLabel() ?? 'Hosted by '.$event->creator->name }}</span>
        </p>
    </div>
</article>
@endif
