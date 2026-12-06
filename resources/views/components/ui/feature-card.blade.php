@props(['event'])

@php
    $sport = $event->sportSelection();
    $uploaded = filled($event->photo_path);
    $marketing = ! $uploaded && is_file(public_path('images/marketing/'.$sport.'.webp'));
    $src = $uploaded
        ? $event->photoUrl()
        : ($marketing
            ? asset('images/marketing/'.$sport.'.webp')
            : asset('images/sports/'.$event->defaultPhotoSlug().'.svg'));
    $userId = auth()->id();
    $joined = false;

    if ($userId !== null) {
        $joined = $event->relationLoaded('participants')
            ? $event->participants->contains(fn ($player) => (int) $player->id === (int) $userId && $player->pivot?->status === 'going')
            : $event->participants()->where('users.id', $userId)->wherePivot('status', 'going')->exists();
    }

    $relative = $event->relativeStartLabel();
@endphp

<article data-highlight="1" {{ $attributes->merge(['class' => 'feature-card']) }}>
    <a class="feature-media {{ $uploaded || $marketing ? '' : 'is-fallback' }}" href="{{ route('events.show', $event) }}" aria-label="View {{ $event->title }}">
        <img src="{{ $src }}" alt="" width="640" height="360" />
        <x-ui.image-pill :label="$event->sportLabel()" />
        <x-ui.status-pill :event="$event" />
    </a>
    <div class="feature-body">
        <div class="feature-kicker">
            <span class="feature-stamp">Next up</span>
            <p class="feature-when">
                <span class="feature-date">{{ $event->whenLabel() }}</span>
                @if ($relative)
                    <span class="feature-soon">· {{ $relative }}</span>
                @endif
            </p>
        </div>
        <a href="{{ route('events.show', $event) }}"><h3 class="feature-title">{{ $event->title }}</h3></a>
        <p class="mt-1 flex min-w-0 items-center gap-2 text-sm font-bold text-ink">
            @if ($event->creator->topBadge())
                <x-ui.award :badge="$event->creator->topBadge()" mini />
            @endif
            <span class="truncate">{{ $event->hostShowUpLabel() ?? 'Hosted by '.$event->creator->name }}</span>
        </p>
        <a class="feature-place" href="{{ $event->mapUrl() }}" target="_blank" rel="noopener noreferrer">
            <x-ui.icon name="map-pin" class="h-4 w-4" />
            <span>{{ $event->location }}</span>
        </a>
        <div class="feature-chips">
            @if ($event->seekingPlayer())
                <x-ui.badge tone="warn">Need a player</x-ui.badge>
            @endif
            <span class="feature-chip">{{ $event->levelLabel() }}</span>
            @if ($event->come_solo)
                <span class="feature-chip">Come solo</span>
            @endif
            @if ($event->visibility === 'private')
                <span class="feature-chip">Private</span>
            @endif
        </div>
        <div class="feature-foot">
            <div class="feature-people">
                @if ($event->relationLoaded('goingParticipants') && $event->goingParticipants->isNotEmpty())
                    <span class="host-avatars" aria-hidden="true">
                        @foreach ($event->goingParticipants->take(3) as $player)
                            <x-ui.avatar :name="$player->name" :user="$player" size="meta" />
                        @endforeach
                    </span>
                @endif
                <span class="feature-count">{{ $event->playersLabel() }}</span>
            </div>
            @if ($joined)
                <a class="feature-in" href="{{ route('events.show', $event) }}">
                    <x-ui.icon name="check" class="h-4 w-4" />
                    You're in
                </a>
            @else
                <div class="feature-cta">
                    <a class="join-button bg-orange" href="{{ route('events.show', $event) }}">I'm in <x-ui.icon name="arrow-right" class="h-3.5 w-3.5" /></a>
                </div>
            @endif
        </div>
    </div>
</article>
