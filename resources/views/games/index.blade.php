<x-app-layout title="What's on" description="See what's on near you and go play.">
    <x-ui.page-band
        eyebrow="NEAR YOU"
        title="What's on"
        subtitle="Near you. Pick one and go."
        photo="volleyball.webp"
        sticker="PICK|ONE"
    />

    <div class="page-wrap page-stack">
        @include('games.partials.starting-soon')

        @auth
            <div class="action-row">
                <x-ui.button :href="route('events.create')">Start a game <x-ui.icon name="arrow-right" class="h-4 w-4" /></x-ui.button>
            </div>
        @endauth

        @include('games.partials.list')
    </div>
</x-app-layout>
