<x-app-layout title="Venues" description="Every tennis and padel court in Riga.">
    <x-ui.page-band
        eyebrow="NEAR YOU"
        title="Venues"
        subtitle="Every tennis and padel court in Riga."
        photo="tennis.webp"
        sticker="FIND|A COURT"
    />

    <div class="page-wrap page-stack">
        @auth
            <section
                class="venues-board"
                x-data="venuesBoard({{ \Illuminate\Support\Js::from($pins) }}, @js(url('/venues')))"
                aria-labelledby="venues-map-heading"
            >
                <h2 id="venues-map-heading" class="sr-only">Courts in Riga</h2>

                <div class="venues-filters" role="group" aria-label="Sport">
                    <button type="button" class="choice-pill" :class="sport === 'all' ? 'is-selected' : ''" :aria-pressed="(sport === 'all').toString()" @click="setSport('all')">All</button>
                    <button type="button" class="choice-pill" :class="sport === 'tennis' ? 'is-selected' : ''" :aria-pressed="(sport === 'tennis').toString()" @click="setSport('tennis')">Tennis</button>
                    <button type="button" class="choice-pill" :class="sport === 'padel' ? 'is-selected' : ''" :aria-pressed="(sport === 'padel').toString()" @click="setSport('padel')">Padel</button>
                </div>

                <div class="venues-layout">
                    <div>
                        <div id="venues-map" class="venues-map" x-ref="map" role="region" aria-label="Map of courts"></div>
                        @if ($mapsKey === '')
                            <p class="mt-3 text-sm text-ink-muted">The map isn't set up yet.</p>
                        @endif
                        <p class="venues-credit">Places data © <a href="https://www.google.com/maps" target="_blank" rel="noopener">Google</a></p>
                    </div>

                    <div class="venues-side">
                        <ul class="venues-list">
                            <template x-for="venue in shown()" :key="venue.id">
                                <li>
                                    <button type="button" class="venues-row" :aria-current="selected === venue.id ? 'true' : 'false'" @click="open(venue.id)">
                                        <span class="venues-row-name" x-text="venue.name"></span>
                                        <span class="venues-row-sports" x-text="venue.labels.join(' · ')"></span>
                                    </button>
                                </li>
                            </template>
                        </ul>
                        <p class="text-sm text-ink-muted" x-show="shown().length === 0" x-cloak x-text="venues.length === 0 ? 'No courts on the map yet.' : 'No courts for this sport.'"></p>

                        <article class="venues-card" x-show="loading || failed || card" x-cloak>
                            <p x-show="loading">Loading this court.</p>
                            <p x-show="failed && ! loading">Court details aren't loading. Try again.</p>
                            <template x-if="card">
                                <div>
                                    <div class="venues-photos" x-show="card.photos.length" tabindex="0" aria-label="Photos">
                                        <template x-for="photo in card.photos" :key="photo.uri">
                                            <figure>
                                                <img :src="photo.uri" alt="">
                                                <figcaption>
                                                    <template x-for="author in photo.authors" :key="author.name">
                                                        <span>
                                                            Photo by
                                                            <a x-show="author.uri" :href="author.uri" target="_blank" rel="noopener" x-text="author.name"></a>
                                                            <span x-show="! author.uri" x-text="author.name"></span>
                                                        </span>
                                                    </template>
                                                </figcaption>
                                            </figure>
                                        </template>
                                    </div>
                                    <h3 class="venues-card-name" x-text="card.name"></h3>
                                    <p class="venues-row-sports" x-text="card.sports.join(' · ')"></p>
                                    <p class="venues-fact" x-show="card.rating !== null">
                                        <x-ui.icon name="star" class="h-5 w-5 text-ink-faint" />
                                        <span><span x-text="card.rating"></span><span x-show="card.rating_count" x-text="' · ' + card.rating_count + ' reviews'"></span></span>
                                    </p>
                                    <p class="venues-fact" x-show="card.open_now === true"><x-ui.icon name="clock" class="h-5 w-5 text-ink-faint" /><span>Open now</span></p>
                                    <p class="venues-fact" x-show="card.open_now === false"><x-ui.icon name="clock" class="h-5 w-5 text-ink-faint" /><span>Closed now</span></p>
                                    <ul class="venues-hours" x-show="card.hours.length">
                                        <template x-for="line in card.hours" :key="line">
                                            <li x-text="line"></li>
                                        </template>
                                    </ul>
                                    <p class="venues-fact" x-show="card.address">
                                        <x-ui.icon name="map-pin" class="h-5 w-5 text-ink-faint" />
                                        <span x-text="card.address"></span>
                                    </p>
                                    <a class="venues-fact" x-show="card.phone" :href="'tel:' + card.phone.split(' ').join('')">
                                        <x-ui.icon name="link" class="h-5 w-5 text-ink-faint" />
                                        <span x-text="card.phone"></span>
                                    </a>
                                    <a class="venues-fact" x-show="card.website" :href="card.website" target="_blank" rel="noopener">
                                        <x-ui.icon name="link" class="h-5 w-5 text-ink-faint" />
                                        <span x-text="card.website.replace('https://', '').replace('http://', '').split('/')[0]"></span>
                                    </a>
                                    <a class="venues-directions" x-show="card.maps_url" :href="card.maps_url" target="_blank" rel="noopener">Directions</a>
                                    <div x-show="card.games.length">
                                        <h4 class="venues-games-title">Coming up</h4>
                                        <ul class="venues-games">
                                            <template x-for="game in card.games" :key="game.url">
                                                <li>
                                                    <a :href="game.url" x-text="game.title"></a>
                                                    <span x-text="game.when"></span>
                                                </li>
                                            </template>
                                        </ul>
                                    </div>
                                    <p class="venues-credit">Places data © <a href="https://www.google.com/maps" target="_blank" rel="noopener">Google</a></p>
                                </div>
                            </template>
                        </article>
                    </div>
                </div>
            </section>

            @if ($mapsKey !== '')
                <script>
                    window.ejamVenuesReady = function () {
                        window.ejamVenuesMapLoaded = true;
                        document.dispatchEvent(new Event('ejam-venues-map'));
                    };
                </script>
                <script async src="https://maps.googleapis.com/maps/api/js?key={{ $mapsKey }}&callback=ejamVenuesReady&v=weekly&loading=async"></script>
            @endif
        @else
            <section class="venues-lock" aria-labelledby="venues-invite-title">
                <img src="{{ asset('images/venues-map.svg') }}" alt="" class="venues-lock-art">
                <div class="venues-lock-veil">
                    <div class="venues-invite">
                        <h2 id="venues-invite-title">See every court in Riga</h2>
                        <p>Tennis and padel courts, on one map.</p>
                        <x-ui.button :href="route('register')">Create account</x-ui.button>
                        <x-ui.button variant="secondary" :href="route('login')">Log in</x-ui.button>
                    </div>
                </div>
            </section>
        @endauth
    </div>
</x-app-layout>
