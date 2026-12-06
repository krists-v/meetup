<x-app-layout title="What's on" description="See what's on near you and go play.">
    <x-ui.page-band
        eyebrow="NEAR YOU"
        title="What's on"
        subtitle="Near you. Pick one and go."
        photo="volleyball.webp"
        sticker="PICK|ONE"
    />

    <div class="page-wrap page-stack">
        <p class="text-sm font-bold">
            <a class="text-ink underline decoration-line underline-offset-4 hover:text-ink-muted" href="{{ route('events.board') }}">Pro padel events →</a>
        </p>

        @include('games.partials.starting-soon')

        @include('games.partials.list')
    </div>
</x-app-layout>
