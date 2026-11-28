<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.meta', [
            'title' => 'EJAM',
            'description' => "Bored at home? See what's on near you and go play.",
            'url' => url('/'),
        ])
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas font-sans text-ink antialiased">
        {{-- Photos: Unsplash, saved in public/images/marketing. hero photo-1526232761682-d26e03ac148e, closing photo-1521412644187-c49fa049e84d, padel photo-1622279457486-62dcc4a431d6, football photo-1574629810360-7efbbe195018, basketball photo-1546519638-68e109498ffc, volleyball photo-1612872087720-bb876e2e67d1, climbing photo-1522163182402-834f871fd851, running photo-1552674605-db6ffd4facb5, reassurance photo-1529156069898-49953e39b3ac. --}}
        <x-ui.shell>
            @include('games.partials.starting-soon', ['stripClass' => 'section-wrap pt-8'])

            @php
                $faces = $weekendGames
                    ->flatMap(fn ($event) => $event->goingParticipants)
                    ->unique('id')
                    ->take(4);
                $goingTotal = $weekendGames->sum(fn ($event) => $event->goingCount());
                $marketingPhotos = [
                    'padel' => 'padel.webp',
                    'football' => 'football.webp',
                    'basketball' => 'basketball.webp',
                    'volleyball' => 'volleyball.webp',
                    'climbing' => 'climbing.webp',
                    'running' => 'running.webp',
                ];
            @endphp

            <section class="hero">
                <div class="hero-photo"></div>
                <div class="hero-content">
                    <div class="eyebrow"><span class="live-dot"></span> RIGA, LATVIA <span class="eyebrow-line"></span> YOUR NEXT GOOD STORY</div>
                    <h1>Bored?<br><span>Go play.</span></h1>
                    <p>Good people. A game you love. That feeling you forgot you were missing.</p>
                    <div class="hero-actions">
                        <a href="{{ route('games.index') }}" class="hero-button">Find a game <x-ui.icon name="arrow-right" class="h-4 w-4" /></a>
                        <a href="{{ route('bored') }}" class="hero-quiet">Bored?</a>
                    </div>
                    @if ($faces->isNotEmpty() && $goingTotal > 0)
                        <div class="hero-social">
                            <div class="host-avatars">
                                @foreach ($faces as $face)
                                    <x-ui.avatar :name="$face->name" :user="$face" size="meta" />
                                @endforeach
                            </div>
                            <span><strong>{{ $goingTotal }}</strong> already out there this weekend</span>
                        </div>
                    @endif
                </div>
                <div class="hero-sticker">YOUR<br>PEOPLE<br>ARE OUT<br>THERE <x-ui.icon name="arrow-down-right" class="mt-2 h-4 w-4" /></div>
                <div class="hero-caption">LESS SCROLLING. MORE SCORE-ING.</div>
            </section>

            <main>
                <section class="weekend section-wrap" id="games">
                    <div class="section-top">
                        <div>
                            <div class="eyebrow dark-eyebrow"><span class="live-dot"></span> THIS WEEKEND IN RIGA</div>
                            <h2>Plans? <span>Sorted.</span></h2>
                        </div>
                        <a href="{{ route('games.index') }}" class="text-link">See all games <x-ui.icon name="arrow-up-right" class="h-4 w-4" /></a>
                    </div>
                    @if ($weekendGames->isEmpty())
                        <x-ui.empty-state
                            title="Nothing on this weekend."
                            description="See what's on another day, or start a game."
                        >
                            <x-slot:action>
                                <x-ui.button :href="route('games.index')" block>See what's on</x-ui.button>
                            </x-slot:action>
                        </x-ui.empty-state>
                    @else
                        <div class="game-list">
                            @foreach ($weekendGames as $event)
                                <x-ui.game-card :event="$event" />
                            @endforeach
                        </div>
                    @endif
                    <a href="{{ route('games.index') }}" class="mobile-see-all">See all games <x-ui.icon name="arrow-right" class="h-4 w-4" /></a>
                </section>

                <section class="activities section-wrap" id="activities">
                    <div class="section-top">
                        <div>
                            <div class="eyebrow dark-eyebrow">PICK YOUR KIND OF FUN</div>
                            <h2>What are we <span>playing?</span></h2>
                        </div>
                        <p class="section-note">No teams to organise. No group chat<br>that dies after three messages.</p>
                    </div>
                    <div class="activity-grid">
                        @foreach (App\Models\Event::ACTIVITIES as $slug => $activity)
                            @continue($slug === 'other')
                            @php
                                $count = (int) ($activityCounts[$slug] ?? 0);
                                $params = ['sport' => $slug];
                                if (($activity['setting'] ?? null) === 'indoor') {
                                    $params['setting'] = 'indoor';
                                }
                                $photo = $marketingPhotos[$slug] ?? null;
                                $image = $photo
                                    ? asset('images/marketing/'.$photo)
                                    : asset('images/sports/'.$slug.'.svg');
                            @endphp
                            <a
                                class="activity-tile {{ in_array($loop->index % 6, [0, 3], true) ? 'activity-wide' : '' }}"
                                href="{{ route('games.index', $params) }}"
                                style="background-image: linear-gradient(0deg, rgba(15, 19, 17, 0.72), transparent 70%), url('{{ $image }}')"
                            >
                                <span class="activity-count">{{ $count }} {{ \Illuminate\Support\Str::plural('game', $count) }}</span>
                                <span class="activity-title">{{ $activity['label'] }} <x-ui.icon name="arrow-up-right" class="h-4 w-4" /></span>
                            </a>
                        @endforeach
                    </div>
                </section>

                <section class="how-section" id="how">
                    <div class="how-inner">
                        <div class="how-heading">
                            <div class="eyebrow"><span class="live-dot"></span> THE WHOLE THING, REALLY</div>
                            <h2>Three steps.<br><span>Zero awkward.</span></h2>
                            <p>Turns out making new friends is easier when there's a ball involved.</p>
                            <a href="{{ route('how-it-works') }}" class="text-link mt-4" style="color: white; border-color: rgb(var(--lime));">See how a game works <x-ui.icon name="arrow-up-right" class="h-4 w-4" /></a>
                        </div>
                        <div class="steps">
                            <div class="step">
                                <span class="step-number">01</span>
                                <div>
                                    <h3>Find a game</h3>
                                    <p>Pick a sport, a time and a game that feels like you. Easy.</p>
                                </div>
                                <x-ui.icon name="arrow-up-right" class="step-arrow h-5 w-5" />
                            </div>
                            <div class="step">
                                <span class="step-number">02</span>
                                <div>
                                    <h3>Tap I'm in</h3>
                                    <p>Save your spot. Get the details. Maybe tell a friend. Or don't.</p>
                                </div>
                                <x-ui.icon name="arrow-up-right" class="step-arrow h-5 w-5" />
                            </div>
                            <div class="step">
                                <span class="step-number">03</span>
                                <div>
                                    <h3>Show up and play</h3>
                                    <p>We'll handle the introductions. You just bring yourself.</p>
                                </div>
                                <x-ui.icon name="arrow-up-right" class="step-arrow h-5 w-5" />
                            </div>
                        </div>
                    </div>
                </section>

                <section class="reassurance section-wrap">
                    <div class="reassurance-photo">
                        <span class="photo-stamp">GOOD<br>VIBES<br>ONLY</span>
                    </div>
                    <div class="reassurance-copy">
                        <div class="eyebrow dark-eyebrow">A NOTE FOR THE NEW KID</div>
                        <h2>New here?<br><span>Totally fine.</span></h2>
                        <p>Most people come on their own. Nobody knows everybody. The first five minutes are a little weird for all of us, then someone asks what you play and it just clicks.</p>
                        <p>Beginners are welcome. Come as you are.</p>
                        <a href="{{ route('games.index') }}" class="text-link">Find your first game <x-ui.icon name="arrow-right" class="h-4 w-4" /></a>
                    </div>
                </section>

                <section class="faq-section section-wrap" id="faq" x-data="{ faq: 0 }">
                    <div class="faq-intro">
                        <div class="eyebrow dark-eyebrow">FAIR QUESTIONS</div>
                        <h2>Good to <span>know.</span></h2>
                        <p>Still on the fence? Here's the short version.</p>
                        <a href="mailto:{{ config('app.contact_email') }}" class="text-link">Ask us anything <x-ui.icon name="arrow-up-right" class="h-4 w-4" /></a>
                    </div>
                    <div class="faq-list">
                        @foreach ([
                            ['Do I need to be good at the sport?', 'Not even a little. Beginners are welcome. Games are labelled by level, and most are there to have fun, not to make the national team.'],
                            ['Can I come on my own?', 'Absolutely. Most people do. Show up and meet someone new.'],
                            ['What if I have to cancel?', 'Life happens. Cancel from your game and say you can\'t make it, so the next person can take the spot.'],
                            ['How do I host a game?', 'Pick a sport, a place and a time. EJAM gets the word out and sorts the spots. You just show up and play.'],
                        ] as $item)
                            <div class="faq-item" :class="faq === {{ $loop->index }} ? 'faq-open' : ''">
                                <button type="button" @click="faq = faq === {{ $loop->index }} ? null : {{ $loop->index }}" :aria-expanded="(faq === {{ $loop->index }}).toString()">
                                    <span>{{ $item[0] }}</span>
                                    <x-ui.icon name="plus" class="h-4 w-4" />
                                </button>
                                <p x-show="faq === {{ $loop->index }}" x-cloak>{{ $item[1] }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="closing-banner" id="host">
                    <div class="closing-image"></div>
                    <div class="closing-content">
                        <div class="eyebrow"><span class="live-dot"></span> RIGA IS BETTER OUTSIDE</div>
                        <h2>Bored?<br><span>Go play.</span></h2>
                        <div class="closing-actions">
                            <a href="{{ route('games.index') }}" class="hero-button">Find a game <x-ui.icon name="arrow-right" class="h-4 w-4" /></a>
                            <a href="{{ route('register') }}" class="closing-host">Got a game in mind? <strong>Host it <x-ui.icon name="arrow-up-right" class="h-4 w-4" /></strong></a>
                        </div>
                    </div>
                    <div class="closing-side-note">SEE YOU OUT THERE, RIGA.</div>
                </section>
            </main>
        </x-ui.shell>
    </body>
</html>
