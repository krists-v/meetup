<x-app-layout title="Start a game" description="A name, an activity, and a place. Set a time, or let people pick one.">
    <x-ui.page-band
        eyebrow="HOST"
        title="Start a game"
        subtitle="A name, an activity, and a place. Set a time, or let people pick one."
        photo="football.webp"
        sticker="YOUR|GAME"
        short
    />

    <div class="page-wrap">
        @include('events.partials.form')
    </div>
</x-app-layout>
