<x-app-layout title="What's on" description="See what's on near you and go play.">
    <x-ui.page-band
        eyebrow="NEAR YOU"
        title="What's on"
        subtitle="Near you. Pick one and go."
        photo="volleyball.webp"
        sticker="PICK|ONE"
    />

    <div class="page-wrap page-stack">
        @if ($showProPadel)
            @include('partials.pro-padel')
        @endif

        @include('games.partials.starting-soon')

        @include('games.partials.list')
    </div>
</x-app-layout>
