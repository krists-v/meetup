<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.meta', [
            'title' => 'How it works · EJAM',
            'description' => 'Get off the couch, find a game near you, and play with someone new.',
        ])
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas font-sans text-ink antialiased">
        <x-ui.shell>
            <x-ui.page-band
                eyebrow="HOW IT WORKS"
                title="How it works"
                subtitle="From the couch to a game near you."
                photo="football.webp"
                sticker="THREE|STEPS"
            />

            <div class="page-wrap">
                <div class="step-grid">
                    <article class="step-card">
                        <span class="step-index">01</span>
                        <h2>Get off the couch</h2>
                        <p>EJAM is for a rainy Saturday when you are bored at home. See what is on nearby, go play, and meet someone new.</p>
                    </article>
                    <article class="step-card">
                        <span class="step-index">02</span>
                        <h2>Find a game</h2>
                        <p>Open what's on near you. Pick an activity, a day, or a place. A public game is there for anyone. A private game opens with the link the host sends.</p>
                    </article>
                    <article class="step-card">
                        <span class="step-index">03</span>
                        <h2>Tap I'm in</h2>
                        <p>On an open game, I'm in puts you on the list. If it is full, you can join the waitlist. If the host is taking requests, they confirm you before the spot is yours.</p>
                    </article>
                    <article class="step-card">
                        <span class="step-index">04</span>
                        <h2>Before you play</h2>
                        <p>You get a reminder before the game. Leave a note if you are bringing a ball, or if you will be a few minutes late.</p>
                    </article>
                    <article class="step-card">
                        <span class="step-index">05</span>
                        <h2>Host a game</h2>
                        <p>Add a photo so people recognise the place. If you are splitting a cost, put the total and each person sees their share. Set the level, so a beginner knows they fit. The roster is where you confirm who is in.</p>
                    </article>
                    <article class="step-card">
                        <span class="step-index">06</span>
                        <h2>Show up</h2>
                        <p>Your show-up score is how often you actually played. If someone ruins a game, report them. Block them if you do not want to share a game again.</p>
                    </article>
                </div>
            </div>

            <section class="page-wrap">
                <div class="qa-grid">
                    <div>
                        <div class="eyebrow dark-eyebrow"><span class="live-dot"></span> GOOD TO KNOW</div>
                        <h2 class="display-title mt-3">A few questions</h2>
                    </div>
                    <div class="grid gap-4 text-base text-ink-muted">
                        <p>Is it free? Yes. EJAM does not charge you to find a game or to host one.</p>
                        <p>Who do I pay? If a game has a cost, you pay the host. EJAM never takes that money.</p>
                        <p>What if plans change? Say you can't make it. If you are hosting, cancel the game so people can make another plan.</p>
                        <div class="action-row">
                            <x-ui.button :href="route('games.index')" block>Find a game <x-ui.icon name="arrow-right" class="h-4 w-4" /></x-ui.button>
                        </div>
                    </div>
                </div>
            </section>
        </x-ui.shell>
    </body>
</html>
