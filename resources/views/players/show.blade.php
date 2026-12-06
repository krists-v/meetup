<x-app-layout :title="$player->name" :description="$player->name">
    <x-ui.page-band
        eyebrow="PLAYER"
        :title="$player->name"
        :subtitle="auth()->user()->is($player) ? 'This is you.' : 'On the games they join.'"
        photo="climbing.webp"
        short
    />

    <div class="page-wrap">
        <div class="profile-grid">
            <x-ui.card class="flex items-center gap-4">
                <x-ui.avatar :name="$player->name" :user="$player" size="photo" />
                <div class="min-w-0">
                    <p class="truncate text-lg font-extrabold text-ink">{{ $player->name }}</p>
                    <x-ui.badge tone="neutral" class="mt-2" data-attendance="{{ $player->attendanceLabel() }}">{{ $player->attendanceLabel() }}</x-ui.badge>
                </div>
            </x-ui.card>

            <x-ui.card class="space-y-3">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="font-display text-2xl font-normal uppercase text-ink">Badges</h2>
                    <a class="text-sm font-bold text-ink underline underline-offset-2" href="{{ route('badges') }}">How badges work</a>
                </div>
                @if ($owner)
                    <div class="award-grid">
                        @foreach ($awards['lifetime'] as $award)
                            <x-ui.award :badge="$award" />
                        @endforeach
                        @foreach ($awards['champions'] as $award)
                            <x-ui.award :badge="$award" />
                        @endforeach
                    </div>
                @else
                    @php $earned = collect($awards['lifetime'])->filter(fn ($award) => $award['earned'])->values(); @endphp
                    @if ($earned->isEmpty() && $awards['champions']->isEmpty())
                        <p class="text-base text-ink-muted">No badges yet.</p>
                    @else
                        <div class="award-grid">
                            @foreach ($earned as $award)
                                <x-ui.award :badge="$award" />
                            @endforeach
                            @foreach ($awards['champions'] as $award)
                                <x-ui.award :badge="$award" />
                            @endforeach
                        </div>
                    @endif
                @endif
            </x-ui.card>

            @if (auth()->user()->is($player))
                <x-ui.card class="space-y-3">
                    <p class="text-base text-ink-muted">This is you.</p>
                    <div class="action-row">
                        <x-ui.button :href="route('profile.edit')" variant="secondary">Edit your profile</x-ui.button>
                    </div>
                </x-ui.card>
            @else
                <x-ui.card class="space-y-4" id="report">
                    @include('players.partials.actions', ['player' => $player, 'prefix' => 'profile', 'open' => true])
                </x-ui.card>
            @endif
        </div>
    </div>
</x-app-layout>
