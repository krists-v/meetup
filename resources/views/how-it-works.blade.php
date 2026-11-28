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
            <section class="how-section">
                <div class="how-inner">
                    <div class="how-heading">
                        <div class="eyebrow"><span class="live-dot"></span> HOW IT WORKS</div>
                        <h1 class="font-display text-5xl font-normal uppercase leading-none sm:text-6xl">How it works</h1>
                        <p>From the couch to a game near you.</p>
                    </div>
                    <div class="steps">
                        <div class="step">
                            <span class="step-number">01</span>
                            <div>
                                <h2>Get off the couch</h2>
                                <p>EJAM is for a rainy Saturday when you are bored at home. See what is on nearby, go play, and meet someone new.</p>
                            </div>
                            <x-ui.icon name="arrow-up-right" class="step-arrow h-5 w-5" />
                        </div>
                        <div class="step">
                            <span class="step-number">02</span>
                            <div>
                                <h2>Find a game</h2>
                                <p>Open what's on near you. Pick an activity, a day, or a place. A public game is there for anyone. A private game opens with the link the host sends.</p>
                            </div>
                            <x-ui.icon name="arrow-up-right" class="step-arrow h-5 w-5" />
                        </div>
                        <div class="step">
                            <span class="step-number">03</span>
                            <div>
                                <h2>Tap I'm in</h2>
                                <p>On an open game, I'm in puts you on the list. If it is full, you can join the waitlist. If the host is taking requests, they confirm you before the spot is yours.</p>
                            </div>
                            <x-ui.icon name="arrow-up-right" class="step-arrow h-5 w-5" />
                        </div>
                        <div class="step">
                            <span class="step-number">04</span>
                            <div>
                                <h2>Before you play</h2>
                                <p>You get a reminder before the game. Leave a note if you are bringing a ball, or if you will be a few minutes late.</p>
                            </div>
                            <x-ui.icon name="arrow-up-right" class="step-arrow h-5 w-5" />
                        </div>
                        <div class="step">
                            <span class="step-number">05</span>
                            <div>
                                <h2>Host a game</h2>
                                <p>Add a photo so people recognise the place. If you are splitting a cost, put the total and each person sees their share. Set the level, so a beginner knows they fit. The roster is where you confirm who is in.</p>
                            </div>
                            <x-ui.icon name="arrow-up-right" class="step-arrow h-5 w-5" />
                        </div>
                        <div class="step">
                            <span class="step-number">06</span>
                            <div>
                                <h2>Show up</h2>
                                <p>Your show-up score is how often you actually played. If someone ruins a game, report them. Block them if you do not want to share a game again.</p>
                            </div>
                            <x-ui.icon name="arrow-up-right" class="step-arrow h-5 w-5" />
                        </div>
                    </div>
                </div>
            </section>

            <section class="section-wrap py-16">
                <h2 class="display-title">A few questions</h2>
                <div class="mt-6 max-w-xl space-y-3 text-base text-ink-muted">
                    <p>Is it free? Yes. EJAM does not charge you to find a game or to host one.</p>
                    <p>Who do I pay? If a game has a cost, you pay the host. EJAM never takes that money.</p>
                    <p>What if plans change? Say you can't make it. If you are hosting, cancel the game so people can make another plan.</p>
                </div>
                <div class="mt-8 max-w-xs">
                    <x-ui.button :href="route('games.index')" block>Find a game</x-ui.button>
                </div>
            </section>
        </x-ui.shell>
    </body>
</html>
