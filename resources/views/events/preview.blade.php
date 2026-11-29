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
                    <img src="{{ $event->photoUrl($joinToken) }}" alt="{{ $event->sportLabel() }}" />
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
                        <p class="text-base text-ink-muted">{{ $event->hostShowUpLabel() ?? 'Hosted by '.$event->creator->name }}</p>
                    </div>
                </div>
            </article>

            @include('events.partials.venue', ['spaced' => true])

            <div class="action-stack">
                <x-ui.button variant="secondary" :href="$event->whatsAppUrl()" target="_blank" rel="noopener noreferrer" block>Share on WhatsApp</x-ui.button>
                <x-ui.button
                    type="button"
                    variant="secondary"
                    block
                    onclick="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($event->shareUrl()) }}); this.textContent = 'Copied';"
                >Copy link</x-ui.button>
                @unless ($event->isPoll())
                    <x-ui.button variant="secondary" :href="route('events.calendar', ['event' => $event, 'token' => $joinToken])" block>Add to your calendar</x-ui.button>
                    <x-ui.button variant="secondary" :href="\App\Support\GameCalendar::for($event)->googleUrl()" target="_blank" rel="noopener noreferrer" block>Google Calendar</x-ui.button>
                @endunless
            </div>
            <div class="space-y-3">
                <p class="text-base text-ink">Log in or sign up to join this game.</p>
                <form id="join-form" method="POST" action="{{ route('events.join', $event) }}" class="action-stack">
                    @csrf
                    @if ($joinToken)
                        <input type="hidden" name="token" value="{{ $joinToken }}">
                    @endif
                    <div class="hidden sm:block">
                        <x-ui.button type="submit" name="account" value="new" block>Sign up</x-ui.button>
                    </div>
                    <x-ui.button type="submit" name="account" value="login" variant="secondary" block>Log in</x-ui.button>
                </form>
            </div>
            <div class="h-16 sm:hidden" aria-hidden="true"></div>
            <div class="sticky-action fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white p-3 sm:hidden">
                <x-ui.button type="submit" form="join-form" name="account" value="new" block>Sign up</x-ui.button>
            </div>
        @else
            <div class="action-row">
                <x-ui.button :href="route('login')" block>Log in</x-ui.button>
            </div>
        @endif
    </div>
</x-guest-layout>
