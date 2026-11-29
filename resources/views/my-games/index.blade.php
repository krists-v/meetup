<x-app-layout title="My games" description="Games you host, and ones you're in.">
    <x-ui.page-band
        eyebrow="YOUR LIST"
        title="My games"
        subtitle="Games you host, and ones you're in."
        photo="football.webp"
        sticker="SHOW|UP"
        short
    />

    <div class="page-wrap page-stack">
        <div class="toggle-row">
            <div class="toggle-group" role="group" aria-label="Role">
                <x-ui.chip :href="route('my-games.index', ['tab' => 'hosting', 'when' => $when])" :selected="$tab === 'hosting'">Hosting</x-ui.chip>
                <x-ui.chip :href="route('my-games.index', ['tab' => 'playing', 'when' => $when])" :selected="$tab === 'playing'">Playing</x-ui.chip>
            </div>
            <span class="toggle-rule" aria-hidden="true"></span>
            <div class="toggle-group" role="group" aria-label="When">
                <x-ui.chip :href="route('my-games.index', ['tab' => $tab, 'when' => 'upcoming'])" :selected="$when === 'upcoming'">Upcoming</x-ui.chip>
                <x-ui.chip :href="route('my-games.index', ['tab' => $tab, 'when' => 'past'])" :selected="$when === 'past'">Past</x-ui.chip>
            </div>
        </div>

        <x-ui.error :messages="$errors->get('status')" />

        <div class="card-grid-2">
        @forelse ($events as $event)
            @include('my-games.partials.row', ['event' => $event, 'tab' => $tab])
        @empty
            <div class="col-span-full">
            @if ($tab === 'hosting')
                <x-ui.empty-state
                    photo
                    illustration="games"
                    :title="$when === 'past' ? 'No past games you hosted.' : 'Nothing you\'re hosting yet.'"
                    description="Pick a time and a place. People can join from the link."
                >
                    <x-slot name="action">
                        <x-ui.button :href="route('events.create')" block>Host a game</x-ui.button>
                    </x-slot>
                </x-ui.empty-state>
            @else
                <x-ui.empty-state
                    photo
                    illustration="public"
                    :title="$when === 'past' ? 'No past games.' : 'You\'re not in a game yet.'"
                    description="See what's on near you, then say you're in."
                >
                    <x-slot name="action">
                        <x-ui.button :href="route('games.index')" block>Find a game</x-ui.button>
                    </x-slot>
                </x-ui.empty-state>
            @endif
            </div>
        @endforelse
        </div>
    </div>
</x-app-layout>
