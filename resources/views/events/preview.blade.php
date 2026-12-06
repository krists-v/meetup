<x-guest-layout
    :title="$preview->title"
    :description="$preview->description"
    :image="$preview->image"
    :url="$preview->url"
    plain
>
    @if ($event)
        <x-ui.page-band
            eyebrow="COME PLAY"
            :title="$event->title"
            :subtitle="$preview->description"
            photo="padel.webp"
            sticker="YOU'RE|IN?"
        />
    @else
        <x-ui.page-band
            eyebrow="A GAME FOR YOU"
            :title="$preview->title"
            :subtitle="$preview->description"
            photo="reassurance.webp"
            short
        />
    @endif

    <div class="page-wrap page-stack">
        @if ($event)
            <article class="game-top">
                <div class="game-hero-photo">
                    <img src="{{ $event->photoUrl($joinToken) }}" alt="{{ $event->sportLabel() }}" width="1200" height="240" />
                    <x-ui.image-pill :label="$event->sportLabel()" />
                    <x-ui.status-pill :event="$event" />
                </div>
                <div class="min-w-0 space-y-4">
                    <div class="fact-grid">
                        @if ($event->isPoll())
                            <x-ui.info-row variant="time" chip>{{ $event->whenLabel() }}</x-ui.info-row>
                        @else
                            <x-ui.info-row variant="date" chip>{{ $event->whenLabel() }}</x-ui.info-row>
                        @endif
                        <x-ui.info-row variant="place" chip :href="$event->mapUrl()">{{ $event->place_name ?: $event->location }}</x-ui.info-row>
                        <x-ui.info-row variant="spots" chip>{{ $event->playersLabel() }}</x-ui.info-row>
                        <x-ui.info-row variant="level" chip>{{ $event->levelLabel() }}</x-ui.info-row>
                        <x-ui.info-row :variant="$event->isIndoor() ? 'indoor' : 'outdoor'" chip>
                            {{ $event->isIndoor() ? 'Indoors' : 'Outdoors' }}
                        </x-ui.info-row>
                        @if ($event->priceLabel())
                            <x-ui.info-row variant="price" chip>{{ $event->priceLabel() }}</x-ui.info-row>
                        @endif
                    </div>
                    @include('events.partials.map')
                    <x-ui.game-tags :event="$event" />
                    <div class="border-t border-line pt-4">
                        <p class="flex min-w-0 items-center gap-2 text-base text-ink-muted">
                            @if ($event->creator->topBadge())
                                <x-ui.award :badge="$event->creator->topBadge()" mini />
                            @endif
                            <span class="truncate">{{ $event->hostShowUpLabel() ?? 'Hosted by '.$event->creator->name }}</span>
                        </p>
                    </div>
                </div>
            </article>

            @include('events.partials.venue', ['spaced' => true])

            @include('events.partials.share')
            <div class="action-stack">
                @unless ($event->isPoll())
                    <x-ui.button variant="secondary" :href="route('events.calendar', ['event' => $event, 'token' => $joinToken])" block>Add to your calendar</x-ui.button>
                    <x-ui.button variant="secondary" :href="\App\Support\GameCalendar::for($event)->googleUrl()" target="_blank" rel="noopener noreferrer" block>Google Calendar</x-ui.button>
                @endunless
            </div>
            @php
                $joinQuery = array_filter([
                    'token' => $joinToken,
                ]);
            @endphp
            <div class="space-y-3">
                <p class="text-base text-ink">Log in or sign up to join this game.</p>
                <div class="action-stack">
                    <div class="hidden sm:block">
                        <x-ui.button :href="route('events.join', ['event' => $event, 'account' => 'new'] + $joinQuery)" block>Sign up</x-ui.button>
                    </div>
                    <x-ui.button :href="route('events.join', ['event' => $event, 'account' => 'login'] + $joinQuery)" variant="secondary" block>Log in</x-ui.button>
                </div>
            </div>
            <div class="h-16 sm:hidden" aria-hidden="true"></div>
            <div class="sticky-action fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white p-3 sm:hidden">
                <x-ui.button :href="route('events.join', ['event' => $event, 'account' => 'new'] + $joinQuery)" block>Sign up</x-ui.button>
            </div>
        @else
            <div class="action-row">
                <x-ui.button :href="route('login')" block>Log in</x-ui.button>
            </div>
        @endif
    </div>
</x-guest-layout>
