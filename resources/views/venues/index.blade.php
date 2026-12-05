<x-app-layout title="Venues" description="Places to play in Riga.">
    @auth
        <section
            class="venues-app"
            :class="{ 'filters-shut': ! filtersOpen, 'place-open': phone && popupId }"
            x-data="venuesBoard({{ \Illuminate\Support\Js::from($pins) }}, @js(url('/venues')), @js($sportMarks))"
            @keydown.escape.window="clearSelection()"
            aria-labelledby="venues-map-heading"
        >
            <h2 id="venues-map-heading" class="sr-only">Places to play in Riga</h2>
            <div id="venues-map" class="venues-map" x-ref="map" role="region" aria-label="Map of places"></div>
            <div class="venues-far venues-glass bg-white/80 backdrop-blur-xl backdrop-saturate-150" x-show="farAway()" x-cloak role="status">
                <span>EJAM is in Riga for now</span>
                <button type="button" class="venues-far-close" @click="dismissFar()" aria-label="Dismiss">
                    <x-ui.icon name="x" class="h-4 w-4" />
                </button>
            </div>
            @if ($mapsKey === '')
                <p class="venues-missing">The map isn't set up yet.</p>
            @endif

            <button
                type="button"
                class="venues-filters-btn venues-glass bg-white/70 backdrop-blur-xl backdrop-saturate-150"
                x-show="showFiltersButton()"
                x-cloak
                x-transition.opacity.duration.250ms
                @click="openFilters()"
            >
                <x-ui.icon name="sliders" class="h-5 w-5" />
                Filters
                <span class="venues-badge" x-show="activeFilters() > 0" x-text="activeFilters()"></span>
            </button>

            <aside
                class="venues-side venues-glass bg-white/70 backdrop-blur-xl backdrop-saturate-150"
                x-show="panelOpen()"
                x-transition:enter="venues-panel-move"
                x-transition:enter-start="venues-panel-from"
                x-transition:enter-end="venues-panel-to"
                x-transition:leave="venues-panel-move"
                x-transition:leave-start="venues-panel-to"
                x-transition:leave-end="venues-panel-from"
                :class="{ 'is-sheet': sheet === 'filters' }"
                aria-label="Filters"
            >
                <div class="venues-side-bar">
                    <h3 class="venues-side-title">Filters</h3>
                    <button type="button" class="venues-icon-btn venues-collapse" @click="filtersOpen = false" aria-label="Hide filters">
                        <x-ui.icon name="arrow-left" class="h-5 w-5" />
                    </button>
                    <button type="button" class="venues-icon-btn venues-sheet-close" @click="sheet = null" aria-label="Close filters">
                        <x-ui.icon name="x" class="h-5 w-5" />
                    </button>
                </div>
                <div class="venues-side-body">
                    <p class="venues-kicker">Sport</p>
                    <div class="venues-sports" role="group" aria-label="Sport">
                        <button
                            type="button"
                            class="venues-sport"
                            @click="clearSports()"
                            :aria-pressed="(sports.length === 0).toString()"
                            :class="sports.length === 0 ? 'is-selected' : ''"
                        >
                            <x-ui.icon name="sliders" class="venues-sport-icon" />
                            <span class="venues-sport-label">All sports</span>
                            <x-ui.icon name="check" class="venues-sport-check" x-bind:class="sports.length === 0 ? 'is-on' : ''" />
                        </button>
                        @foreach ($sports as $sport)
                            <button
                                type="button"
                                class="venues-sport"
                                style="--sport-ink: rgb(var(--activity-{{ $sport['id'] }}))"
                                @click="toggleSport('{{ $sport['id'] }}')"
                                :aria-pressed="sports.includes('{{ $sport['id'] }}').toString()"
                                :class="sports.includes('{{ $sport['id'] }}') ? 'is-selected' : ''"
                            >
                                <x-sport-icon :sport="$sport['id']" class="venues-sport-icon" />
                                <span class="venues-sport-label">{{ $sport['label'] }}</span>
                                <x-ui.icon name="check" class="venues-sport-check" x-bind:class="sports.includes('{{ $sport['id'] }}') ? 'is-on' : ''" />
                            </button>
                        @endforeach
                    </div>
                    <p class="venues-kicker">Games</p>
                    <button type="button" class="venues-switch" role="switch" :aria-checked="gamesOnly.toString()" :class="gamesOnly ? 'is-on' : ''" @click="toggleGames()">
                        <span>Has upcoming games</span>
                        <span class="venues-switch-ui" aria-hidden="true"><span class="venues-switch-thumb"></span></span>
                    </button>
                </div>
                <div class="venues-side-foot">
                    <button type="button" class="venues-text" @click="reset()">Reset</button>
                    <p class="venues-count" x-text="countLabel()"></p>
                    <button type="button" class="venues-show" @click="sheet = null" x-text="showLabel()">Show places</button>
                </div>
            </aside>

            <div class="venues-rail-fade" x-ref="fade" aria-hidden="true"></div>
            <div class="venues-rail-wrap" x-ref="railWrap">
                <button type="button" class="venues-rail-arrow is-prev" aria-label="Previous places" disabled :disabled="! canPrev" @click="scrollCards(-1)">
                    <x-ui.icon name="chevron-left" class="h-5 w-5" />
                </button>
                <div class="venues-rail" x-ref="rail" aria-label="Places" @scroll.passive="syncArrows()">
                    <template x-for="venue in cards()" :key="venue.id">
                        <article
                            class="venues-rail-card"
                            :data-venue="venue.id"
                            :class="selected === venue.id ? 'is-on' : ''"
                            @mouseenter="hover(venue.id)"
                            @mouseleave="leave()"
                        >
                            <div class="venues-rail-face bg-white/90">
                            <button type="button" class="venues-rail-open" @click="focus(venue.id)">
                                <span class="venues-rail-photo" :style="markStyle(venue.sports[0])">
                                    <template x-if="venue.photo">
                                        <img class="venues-rail-shot" :src="venue.photo" alt="" width="48" height="48" loading="lazy">
                                    </template>
                                    <span class="venues-rail-mark" x-show="! venue.photo" x-html="sportMark(venue.sports[0])"></span>
                                </span>
                                <span class="venues-rail-copy">
                                    <span class="venues-rail-name" x-text="venue.name"></span>
                                    <span class="venues-rail-pills" x-show="venue.labels.length">
                                        <span class="venues-rail-pill" :style="pillStyle(venue.sports[0])" x-text="venue.labels[0]"></span>
                                        <span class="venues-rail-more" x-show="venue.labels.length > 1" x-text="'+' + (venue.labels.length - 1)"></span>
                                    </span>
                                    <span class="venues-rail-facts">
                                        <span class="venues-rail-fact" x-show="distance(venue)">
                                            <x-ui.icon name="map-pin" class="h-4 w-4" />
                                            <span x-text="distance(venue)"></span>
                                        </span>
                                        <span class="venues-rail-fact" :class="venue.games > 0 ? 'is-live' : ''">
                                            <x-ui.icon name="calendar" class="h-4 w-4" />
                                            <span x-text="gamesLabel(venue.games)"></span>
                                        </span>
                                    </span>
                                </span>
                            </button>
                            </div>
                        </article>
                    </template>
                    <p class="venues-empty venues-glass bg-white/70 backdrop-blur-xl backdrop-saturate-150" x-show="cards().length === 0" x-cloak x-text="shown().length === 0 ? (venues.length === 0 ? 'No places on the map yet.' : 'No places for this filter.') : 'No places in this view.'"></p>
                </div>
                <button type="button" class="venues-rail-arrow is-next" aria-label="Next places" disabled :disabled="! canNext" @click="scrollCards(1)">
                    <x-ui.icon name="chevron-right" class="h-5 w-5" />
                </button>
            </div>

            <p class="venues-credit venues-glass bg-white/70 backdrop-blur-xl backdrop-saturate-150">Places data © <a href="https://www.google.com/maps" target="_blank" rel="noopener">Google</a></p>

            <div class="venues-popup bg-white/90" x-show="popupId && popupVenue()" x-cloak :style="phone ? null : popupStyle()" @click.stop>
                <template x-if="popupVenue()">
                    <div class="venues-popup-body">
                        <div class="venues-popup-bar" @touchstart.passive="sheetStart($event)" @touchend="sheetEnd($event)">
                            <span class="venues-popup-grab" aria-hidden="true"></span>
                            <button type="button" class="venues-popup-x" @click="clearSelection()" aria-label="Close">
                                <x-ui.icon name="x" class="h-4 w-4" />
                            </button>
                        </div>
                        <div class="venues-popup-shot" x-show="popupPhoto() || (loading && ! popupLive())">
                            <template x-if="popupPhoto()">
                                <img class="venues-popup-photo" :src="popupPhoto()" alt="" width="290" height="140">
                            </template>
                            <span class="venues-popup-skel" x-show="loading && ! popupPhoto()" aria-hidden="true"></span>
                            <p class="venues-photo-by" x-show="popupAuthor()">
                                Photo by
                                <a x-show="popupAuthor() && popupAuthor().uri" :href="popupAuthor() ? popupAuthor().uri : '#'" target="_blank" rel="noopener" x-text="popupAuthor() ? popupAuthor().name : ''"></a>
                                <span x-show="popupAuthor() && ! popupAuthor().uri" x-text="popupAuthor() ? popupAuthor().name : ''"></span>
                            </p>
                        </div>
                        <h3 class="venues-popup-name" x-text="popupVenue().name"></h3>
                        <span class="venues-rail-pills" x-show="popupVenue().labels.length">
                            <span class="venues-rail-pill" :style="pillStyle(popupVenue().sports[0])" x-text="popupVenue().labels[0]"></span>
                            <span class="venues-rail-more" x-show="popupVenue().labels.length > 1" x-text="'+' + (popupVenue().labels.length - 1)"></span>
                        </span>
                        <div class="venues-popup-meta" x-show="popupLive() || distance(popupVenue())">
                            <template x-if="popupLive()">
                                <span class="venues-popup-live">
                                    <span class="venues-popup-bit" x-show="card.rating !== null">
                                        <x-ui.icon name="star" class="h-4 w-4" />
                                        <span x-text="card.rating"></span>
                                        <span class="venues-popup-muted" x-show="card.rating_count" x-text="'(' + card.rating_count + ')'"></span>
                                    </span>
                                    <span class="venues-popup-bit is-open" x-show="card.open_now === true">
                                        <x-ui.icon name="clock" class="h-4 w-4" />
                                        <span>Open now</span>
                                    </span>
                                    <span class="venues-popup-bit is-closed" x-show="card.open_now === false">
                                        <x-ui.icon name="clock" class="h-4 w-4" />
                                        <span>Closed now</span>
                                    </span>
                                </span>
                            </template>
                            <span class="venues-popup-bit" x-show="distance(popupVenue())">
                                <x-ui.icon name="map-pin" class="h-4 w-4" />
                                <span x-text="distance(popupVenue())"></span>
                            </span>
                        </div>
                        <span class="venues-popup-lines" x-show="loading && ! popupLive()" aria-hidden="true">
                            <span></span>
                            <span></span>
                            <span></span>
                        </span>
                        <template x-if="popupLive()">
                            <div class="venues-popup-contacts">
                                <p class="venues-popup-row" x-show="card.address">
                                    <x-ui.icon name="map-pin" class="h-4 w-4" />
                                    <span class="venues-popup-address" x-text="card.address"></span>
                                </p>
                                <a class="venues-popup-row" x-show="card.phone" :href="telHref(card.phone)">
                                    <x-ui.icon name="phone" class="h-4 w-4" />
                                    <span x-text="card.phone"></span>
                                </a>
                                <a class="venues-popup-row" x-show="safeSite(card.website)" :href="safeSite(card.website)" target="_blank" rel="noopener noreferrer">
                                    <x-ui.icon name="globe" class="h-4 w-4" />
                                    <span x-text="siteHost(card.website)"></span>
                                </a>
                            </div>
                        </template>
                        <div class="venues-popup-foot">
                            <span class="venues-popup-games" x-text="gamesLabel(popupVenue().games)"></span>
                            <button type="button" class="venues-details-btn" @click="detailsOpen = true; sheet = null">Details</button>
                        </div>
                    </div>
                </template>
            </div>

            <article class="venues-details venues-glass bg-white/70 backdrop-blur-xl backdrop-saturate-150" x-show="detailsOpen" x-cloak aria-label="Place details">
                <button type="button" class="venues-text" @click="detailsOpen = false">Close</button>
                <p x-show="loading">Loading this place.</p>
                <p x-show="failed && ! loading">Place details aren't loading. Try again.</p>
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
                        <p class="venues-rail-meta" x-text="card.sports.join(' · ')"></p>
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
                        <p class="venues-inline-credit">Places data © <a href="https://www.google.com/maps" target="_blank" rel="noopener">Google</a></p>
                    </div>
                </template>
            </article>

            @if ($mapsKey !== '')
                <script>
                    window.ejamVenuesReady = function () {
                        window.ejamVenuesMapLoaded = true;
                        document.dispatchEvent(new Event('ejam-venues-map'));
                    };
                    window.gm_authFailure = function () {
                        fetch(@js(route('venues.map-error')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                            },
                            body: '{}',
                        });
                    };
                </script>
                <script async src="https://maps.googleapis.com/maps/api/js?key={{ $mapsKey }}&callback=ejamVenuesReady&v=weekly&loading=async"></script>
            @endif
        </section>
    @else
        <section class="venues-app venues-lock" aria-labelledby="venues-invite-title">
            <img src="{{ asset('images/venues-map.svg') }}" alt="" class="venues-lock-art" width="800" height="520">
            <div class="venues-lock-veil">
                <div class="venues-invite">
                    <h2 id="venues-invite-title">See every court in Riga</h2>
                    <p>Places to play, on one map.</p>
                    <x-ui.button :href="route('register')">Create account</x-ui.button>
                    <x-ui.button variant="secondary" :href="route('login')">Log in</x-ui.button>
                </div>
            </div>
        </section>
    @endauth
</x-app-layout>
