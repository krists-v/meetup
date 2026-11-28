<x-guest-layout
    :title="$preview->title"
    :description="$preview->description"
    :image="$preview->image"
    :url="$preview->url"
    plain
>
    <x-ui.page-header :title="$preview->title" :subtitle="$preview->description" />

    @if ($event)
        <article class="mt-6 overflow-hidden rounded-card border border-line bg-white shadow-card">
            <div class="px-3 pt-3">
                <div class="relative overflow-hidden rounded-2xl">
                    <img src="{{ $event->photoUrl($joinToken) }}" alt="{{ $event->sportLabel() }}" class="h-48 w-full object-cover" />
                    <x-ui.image-pill :label="$event->sportLabel()" />
                    <x-ui.status-pill :event="$event" />
                </div>
            </div>
            <div class="space-y-4 px-5 pb-5 pt-4">
                <h2 class="text-xl font-bold tracking-tight text-ink">{{ $event->title }}</h2>
                <div class="space-y-3 text-lg">
                    @if ($event->isPoll())
                        <x-ui.info-row variant="time">{{ $event->whenLabel() }}</x-ui.info-row>
                    @else
                        <x-ui.info-row variant="date">{{ $event->whenLabel() }}</x-ui.info-row>
                    @endif
                    @unless (filled($event->place_id))
                        <x-ui.info-row variant="place" :href="$event->mapUrl()">{{ $event->location }}</x-ui.info-row>
                        @include('events.partials.map')
                    @endunless
                    <x-ui.info-row variant="spots">{{ $event->playersLabel() }}</x-ui.info-row>
                    <x-ui.info-row variant="level">{{ $event->levelLabel() }}</x-ui.info-row>
                </div>
                <x-ui.game-tags :event="$event" />
                <div class="border-t border-line pt-4">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-base text-ink-muted">{{ $event->hostShowUpLabel() ?? 'Hosted by '.$event->creator->name }}</p>
                        @if ($event->priceLabel())
                            <p class="text-base font-bold text-ink">{{ $event->priceLabel() }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </article>

        @include('events.partials.venue', ['spaced' => true])

        <div class="mt-6 space-y-4">
            <div class="flex flex-col gap-2">
                <x-ui.button variant="secondary" :href="$event->whatsAppUrl()" target="_blank" rel="noopener noreferrer" block>Share on WhatsApp</x-ui.button>
                <x-ui.button
                    type="button"
                    variant="secondary"
                    block
                    onclick="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($event->shareUrl()) }}); this.textContent = 'Copied';"
                >Copy link</x-ui.button>
            </div>
            @unless ($event->isPoll())
                <div class="flex flex-col gap-2">
                    <x-ui.button variant="secondary" :href="route('events.calendar', ['event' => $event, 'token' => $joinToken])" block>Add to your calendar</x-ui.button>
                    <x-ui.button variant="secondary" :href="\App\Support\GameCalendar::for($event)->googleUrl()" target="_blank" rel="noopener noreferrer" block>Google Calendar</x-ui.button>
                </div>
            @endunless
        </div>
        <div class="mt-6 space-y-3">
            <p class="text-base text-ink">Log in or sign up to join this game.</p>
            <form id="join-form" method="POST" action="{{ route('events.join', $event) }}" class="space-y-3">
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
        <div class="mt-6">
            <x-ui.button :href="route('login')" block>Log in</x-ui.button>
        </div>
    @endif
</x-guest-layout>
