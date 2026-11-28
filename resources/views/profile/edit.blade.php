<x-app-layout title="You" description="This is the name people see when you show up.">
    <x-ui.page-band
        eyebrow="YOUR ACCOUNT"
        title="You"
        subtitle="This is the name people see when you show up."
        photo="reassurance.webp"
        short
    />

    <div class="page-wrap">
        <div class="profile-grid">
            <div class="grid gap-4">
                <div class="action-row">
                    <x-ui.button :href="route('my-games.index')" variant="secondary" block>My games</x-ui.button>
                </div>
                <x-ui.card>
                    @include('profile.partials.update-profile-information-form')
                </x-ui.card>
            </div>

            <div class="grid content-start gap-4">
                <x-ui.card>
                    @include('profile.partials.update-password-form')
                </x-ui.card>

                <x-ui.card class="space-y-3">
                    <header>
                        <h2 class="font-display text-2xl font-normal uppercase text-ink">Blocked</h2>
                        <p class="mt-1 text-base text-ink-muted">People you block stay off your games, and their notes stay hidden.</p>
                    </header>
                    @if ($blocked->isEmpty())
                        <p class="text-base text-ink-muted">No one is blocked.</p>
                    @else
                        <ul class="space-y-2">
                            @foreach ($blocked as $person)
                                <li class="space-y-2">
                                    <a href="{{ route('players.show', $person) }}" class="flex min-h-11 min-w-0 items-center text-base font-medium text-ink"><span class="min-w-0 truncate">{{ $person->name }}</span></a>
                                    <form method="POST" action="{{ route('players.unblock', $person) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="secondary">Unblock</x-ui.button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>

                <x-ui.card>
                    @include('profile.partials.delete-user-form')
                </x-ui.card>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <div class="action-row">
                        <x-ui.button type="submit" variant="secondary">Log out</x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
