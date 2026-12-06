<x-app-layout title="Play" description="See what's on near you and go play.">
    <x-ui.page-band
        eyebrow="NEAR YOU"
        title="Play"
        subtitle="Near you. Pick one and go."
        photo="volleyball.webp"
        sticker="PICK|ONE"
    />

    <div class="page-wrap page-stack">
        <p class="text-sm font-bold">
            <a class="text-ink underline decoration-line underline-offset-4 hover:text-ink-muted" href="{{ route('events.board') }}">Events →</a>
        </p>

        @include('games.partials.starting-soon')

        @include('games.partials.list')
    </div>
</x-app-layout>
