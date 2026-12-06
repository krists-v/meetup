@php
    $chip = fn (array $overrides) => route('events.board', array_filter([
        'sport' => array_key_exists('sport', $overrides) ? $overrides['sport'] : $sport,
        'type' => array_key_exists('type', $overrides) ? $overrides['type'] : $type,
    ]));
@endphp

<x-app-layout title="Events" description="Local events in Riga. Tournaments, open courts, clinics, and socials.">
    <x-ui.page-band
        eyebrow="RIGA"
        title="Events"
        subtitle="Tournaments, open courts, and socials near you."
        photo="volleyball.webp"
        short
    />

    <div class="page-wrap page-stack">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="event-filters" role="group" aria-label="Filter events">
                <x-ui.chip label="All sports" :href="$chip(['sport' => null])" :selected="$sport === null" />
                @foreach (App\Models\CommunityEvent::sports() as $key => $label)
                    <x-ui.chip :label="$label" :href="$chip(['sport' => $key])" :selected="$sport === $key" />
                @endforeach
                <x-ui.chip label="All types" :href="$chip(['type' => null])" :selected="$type === null" />
                @foreach (App\Models\CommunityEvent::TYPES as $key => $label)
                    <x-ui.chip :label="$label" :href="$chip(['type' => $key])" :selected="$type === $key" />
                @endforeach
            </div>
            <x-ui.button class="event-post-desktop" :href="$postUrl">Post an event</x-ui.button>
        </div>

        @if ($thisWeek->isEmpty() && $later->isEmpty())
            <x-ui.empty-state
                title="Nothing posted yet."
                description="A tournament, an open court, or a social. Put it up and people can find it."
            >
                <x-slot name="action">
                    <x-ui.button :href="$postUrl" block>Post an event</x-ui.button>
                </x-slot>
            </x-ui.empty-state>
        @else
            @if ($thisWeek->isNotEmpty())
                <section class="space-y-3" aria-labelledby="events-this-week">
                    <h2 id="events-this-week" class="font-display text-3xl font-normal uppercase leading-none text-ink">This week</h2>
                    <div class="card-grid">
                        @foreach ($thisWeek as $event)
                            @include('community-events.partials.card', ['event' => $event])
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($later->isNotEmpty())
                <section class="space-y-3" aria-labelledby="events-later">
                    <h2 id="events-later" class="font-display text-3xl font-normal uppercase leading-none text-ink">Later</h2>
                    <div class="card-grid">
                        @foreach ($later as $event)
                            @include('community-events.partials.card', ['event' => $event])
                        @endforeach
                    </div>
                </section>
            @endif
        @endif

        <div class="event-post-bar">
            <x-ui.button :href="$postUrl" block>Post an event</x-ui.button>
        </div>
    </div>
</x-app-layout>
