<x-app-layout title="Badges" description="How EJAM badges and the monthly leaderboard work.">
    <x-ui.page-band
        eyebrow="SHOW UP"
        title="Badges"
        subtitle="Play, host, and the badges follow. No weather, no luck."
        photo="reassurance.webp"
        short
    />

    <div class="page-wrap page-stack">
        <x-ui.card class="space-y-3">
            <h2 class="font-display text-3xl font-normal uppercase leading-none text-ink">How a game counts</h2>
            <p class="text-base text-ink">Only a game you showed up for counts. The host marks that after the game. A no-show does not count. A game that has not happened yet does not count.</p>
            <p class="text-base text-ink">Badges land on their own, once the host marks you, and again overnight so nothing gets missed. Earning one twice does not add a second copy.</p>
        </x-ui.card>

        <section class="space-y-3" aria-labelledby="badge-list">
            <h2 id="badge-list" class="font-display text-3xl font-normal uppercase leading-none text-ink">Every badge</h2>
            <ul class="space-y-3">
                @foreach ($catalog as $badge)
                    <li>
                        <x-ui.card class="flex items-center gap-4">
                            <x-ui.award :badge="array_merge($badge, ['earned' => true])" mini />
                            <div class="min-w-0">
                                <p class="text-lg font-extrabold text-ink">{{ $badge['name'] }}</p>
                                <p class="text-base text-ink">{{ $badge['detail'] }}</p>
                            </div>
                        </x-ui.card>
                    </li>
                @endforeach
                <li>
                    <x-ui.card class="flex items-center gap-4">
                        <x-ui.award :badge="['name' => 'Champion · Nov 2026', 'tier' => 'champion', 'icon' => 'crown', 'earned' => true]" mini />
                        <div class="min-w-0">
                            <p class="text-lg font-extrabold text-ink">Champion</p>
                            <p class="text-base text-ink">Finish first in a leaderboard list for the month. One badge per list, named for that month, such as Champion · Nov 2026.</p>
                        </div>
                    </x-ui.card>
                </li>
            </ul>
        </section>

        <x-ui.card class="space-y-3">
            <h2 class="font-display text-3xl font-normal uppercase leading-none text-ink">The monthly board</h2>
            <p class="text-base text-ink">The board is the current month, in Riga time. It shows the top 10 in three lists: most games played, top host, and most active venue.</p>
            <p class="text-base text-ink">Most games played counts games you showed up for. Top host counts games you hosted that already happened. Most active venue is the place with the most games that month. The player who showed up there the most gets that champion badge.</p>
            <p class="text-base text-ink">It resets on the 1st. That morning, first place in each list from the month before gets a Champion badge. Those stay on the profile. The new month starts at zero.</p>
            <x-ui.button :href="route('leaderboard')" variant="secondary">See this month</x-ui.button>
        </x-ui.card>
    </div>
</x-app-layout>
