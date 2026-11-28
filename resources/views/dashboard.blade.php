<x-app-layout title="Your games" description="The next one is up top.">
    <x-ui.page-band
        eyebrow="THE NEXT ONE"
        title="Your games"
        subtitle="The next one is up top."
        photo="padel.webp"
        sticker="YOU'RE|UP"
        short
    />

    <div class="page-wrap page-stack">
        <div class="action-row">
            <x-ui.button :href="route('events.create')">Start a game <x-ui.icon name="arrow-right" class="h-4 w-4" /></x-ui.button>
        </div>

        @if ($nextGame)
            <x-ui.section title="Your next game">
                <div class="feature-card">
                    <x-ui.game-card :event="$nextGame" highlight />
                </div>
            </x-ui.section>
        @elseif (! $hasGames)
            <x-ui.empty-state
                photo
                illustration="invites"
                title="Nothing on yet."
                description="Start a game, or see what's on nearby."
            >
                <x-slot name="action">
                    <x-ui.button :href="route('events.create')" block>Start a game</x-ui.button>
                </x-slot>
            </x-ui.empty-state>
        @endif

        @if ($hosting->isNotEmpty())
            <x-ui.section title="Hosting">
                <div class="card-grid">
                    @foreach ($hosting as $event)
                        <x-ui.game-card :event="$event" />
                    @endforeach
                </div>
            </x-ui.section>
        @endif

        @if ($joined->isNotEmpty())
            <x-ui.section title="Joined">
                <div class="card-grid">
                    @foreach ($joined as $event)
                        <x-ui.game-card :event="$event" />
                    @endforeach
                </div>
            </x-ui.section>
        @endif

        <x-ui.section title="Open near you">
            @include('games.partials.filters', ['route' => 'dashboard', 'resultCount' => $openGames->count()])

            <div class="card-grid">
            @forelse ($openGames as $event)
                <x-ui.game-card :event="$event" />
            @empty
                <div class="col-span-full">
                <x-ui.empty-state
                    photo
                    illustration="public"
                    :title="$filters->active() ? 'Nothing for that.' : 'Quiet around here.'"
                    :description="$filters->active() ? 'Try another activity, or a wider day.' : 'Start something, or check back this weekend.'"
                >
                    <x-slot name="action">
                        @if ($filters->active())
                            <x-ui.button variant="secondary" :href="route('dashboard')">Clear filters</x-ui.button>
                        @else
                            <x-ui.button :href="route('events.create')" block>Start a game</x-ui.button>
                        @endif
                    </x-slot>
                </x-ui.empty-state>
                </div>
            @endforelse
            </div>
        </x-ui.section>
    </div>
</x-app-layout>
