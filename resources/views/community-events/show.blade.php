@php
    $user = auth()->user();
    $canEdit = $user !== null && $user->can('update', $event);
    $canDelete = $user !== null && $user->can('delete', $event);
@endphp

<x-app-layout
    :title="$event->title"
    :description="$description"
    :image="$event->previewImage()"
    :url="route('community-events.show', $event)"
>
    <div class="page-wrap page-stack">
        <a href="{{ route('events.board') }}" class="inline-flex min-h-11 items-center gap-1.5 text-xs font-extrabold text-ink hover:text-orange">
            <x-ui.icon name="arrow-left" class="h-4 w-4" /> Events
        </a>

        <article class="event-detail">
            <img class="event-detail-photo" src="{{ $event->coverUrl() }}" alt="" width="1200" height="480">
            <div class="event-detail-body">
                <p class="text-sm font-extrabold uppercase tracking-wide text-ink-muted">{{ $event->typeLabel() }} · {{ $event->sportLabel() }}</p>
                <h1 class="mt-2 font-display text-4xl font-normal uppercase leading-none text-ink">{{ $event->title }}</h1>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <p class="inline-flex min-h-11 items-center gap-2 text-base font-extrabold text-ink">
                        <x-ui.avatar :name="$event->organizer->name" :user="$event->organizer" size="meta" />
                        @if ($event->organizer->topBadge())
                            <x-ui.award :badge="$event->organizer->topBadge()" mini />
                        @endif
                        <span>{{ $event->organizer->name }}</span>
                    </p>
                </div>

                <ul class="mt-4 space-y-1">
                    <li class="flex min-h-11 items-center gap-3 text-base text-ink">
                        <x-ui.icon name="calendar" class="h-5 w-5 text-ink-faint" />
                        <span>{{ $event->whenLabel() }}</span>
                    </li>
                    @if ($event->placeLabel() && $event->mapUrl())
                        <li>
                            <a class="flex min-h-11 items-center gap-3 text-base text-ink" href="{{ $event->mapUrl() }}" target="_blank" rel="noopener noreferrer">
                                <x-ui.icon name="map-pin" class="h-5 w-5 text-ink-faint" />
                                <span>{{ $event->placeLabel() }}</span>
                            </a>
                        </li>
                    @endif
                    @if ($event->price)
                        <li class="flex min-h-11 items-center gap-3 text-base text-ink">
                            <x-ui.icon name="banknote" class="h-5 w-5 text-ink-faint" />
                            <span>{{ $event->price }}</span>
                        </li>
                    @endif
                </ul>

                @if (filled($event->description))
                    <p class="mt-4 max-w-2xl text-base text-ink">{{ $event->description }}</p>
                @endif

                <div class="mt-6 flex flex-wrap gap-3">
                    @if ($event->url)
                        <x-ui.button :href="$event->url" target="_blank" rel="noopener noreferrer">Open the page</x-ui.button>
                    @endif
                    <x-ui.button variant="secondary" :href="route('community-events.calendar', $event)">Add to calendar</x-ui.button>
                    @if ($canEdit)
                        <x-ui.button variant="secondary" :href="route('community-events.edit', $event)">Edit</x-ui.button>
                    @endif
                </div>

                @if ($canDelete)
                    <form class="mt-4" method="POST" action="{{ route('community-events.destroy', $event) }}" onsubmit="return confirm('Remove this event?');">
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger">Remove event</x-ui.button>
                    </form>
                @endif
            </div>
        </article>
    </div>
</x-app-layout>
