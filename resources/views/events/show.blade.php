@php
    $groups = [
        'going' => ['label' => 'Going', 'people' => $event->participants->where('pivot.status', 'going')],
        'waitlist' => [
            'label' => 'Waitlist',
            'people' => $event->waitlistParticipants,
        ],
        'maybe' => ['label' => 'Maybe', 'people' => $event->participants->where('pivot.status', 'maybe')],
        'not_going' => ['label' => 'Not going', 'people' => $event->participants->where('pivot.status', 'not_going')],
    ];
    $goingCount = $groups['going']['people']->count();
    $full = $event->max_participants !== null && $goingCount >= $event->max_participants;
    $offerWaitlist = ! $event->isPoll() && $full && $userStatus !== 'going';
    $rsvpValue = 'going';
    $rsvpLabel = "I'm in";
    $rsvpSettled = false;
    $justJoined = session('joined') === true;
    if ($userStatus === 'going') {
        $rsvpLabel = "You're in";
        $rsvpSettled = true;
    } elseif ($offerWaitlist) {
        $rsvpValue = 'waitlist';
        $rsvpLabel = 'Join the waitlist';
    }
    $countdown = $event->countdownLabel();
@endphp

<x-app-layout
    :title="$preview->title"
    :description="$preview->description"
    :image="$preview->image"
    :url="$preview->url"
>
    <div class="page-wrap">
        <a href="{{ route('games.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-xs font-extrabold text-ink hover:text-orange">
            <x-ui.icon name="arrow-left" class="h-4 w-4" /> All games
        </a>

        <div class="game-screen">
            <div class="game-main">
                <article class="game-hero-block">
                    <div class="game-hero-photo game-hero-compact">
                        <img src="{{ $event->photoUrl() }}" alt="{{ $event->sportLabel() }}" width="1200" height="240" />
                        <x-ui.image-pill :label="$event->sportLabel()" />
                        <x-ui.status-pill :event="$event" />
                    </div>

                    <div class="eyebrow dark-eyebrow mt-4">
                        <span class="live-dot"></span>
                        @if ($event->isPoll())
                            PICK A TIME
                        @else
                            {{ strtoupper($event->event_date->timezone(config('app.timezone'))->format('l')) }}
                            @if ($event->areaLabel() !== '')
                                · {{ strtoupper($event->areaLabel()) }}
                            @endif
                        @endif
                    </div>
                    <span class="detail-chip">{{ strtoupper($event->sportLabel()) }} · {{ strtoupper($event->levelLabel()) }}</span>
                    <h1 class="detail-title text-ink">{{ $event->title }}</h1>
                    @if ($countdown)
                        <p class="game-countdown">{{ $countdown }}</p>
                    @endif
                    @if ($event->description)
                        <p class="detail-description whitespace-pre-line">{{ $event->description }}</p>
                    @endif

                    <div class="fact-grid">
                        <div class="fact-span">
                            @if ($event->isPoll())
                                <x-ui.info-row variant="time" chip>{{ $event->whenLabel() }}</x-ui.info-row>
                            @else
                                <x-ui.info-row variant="date" chip>{{ $event->whenLabel() }}</x-ui.info-row>
                                <div class="fact-links">
                                    <a class="game-cal" href="{{ route('events.calendar', $event) }}">Add to your calendar</a>
                                    <a class="game-cal" href="{{ \App\Support\GameCalendar::for($event)->googleUrl() }}" target="_blank" rel="noopener noreferrer">Google Calendar</a>
                                </div>
                            @endif
                        </div>
                        <x-ui.info-row variant="place" chip :href="$event->mapUrl()">{{ $event->place_name ?: $event->location }}</x-ui.info-row>
                        <x-ui.info-row variant="spots" chip>
                            <span @class(['motion-tick' => $justJoined])>{{ $event->spotsLeftLabel() ?? $event->playersLabel() }}</span>
                        </x-ui.info-row>
                        <x-ui.info-row variant="level" chip>{{ $event->levelLabel() }}</x-ui.info-row>
                        <x-ui.info-row :variant="$event->isIndoor() ? 'indoor' : 'outdoor'" chip>
                            {{ $event->isIndoor() ? 'Indoors' : 'Outdoors' }}
                        </x-ui.info-row>
                        @if ($event->priceLabel())
                            <x-ui.info-row variant="price" chip>{{ $event->priceLabel() }}</x-ui.info-row>
                        @endif
                    </div>
                    @include('events.partials.map')

                    <div class="host-line">
                        <x-ui.avatar :name="$event->creator->name" :user="$event->creator" />
                        <p class="flex min-w-0 flex-1 items-center gap-2 truncate text-base font-extrabold text-ink">
                            @if ($event->creator->topBadge())
                                <x-ui.award :badge="$event->creator->topBadge()" mini />
                            @endif
                            <span class="truncate">{{ $event->hostShowUpLabel() ?? 'Hosted by '.$event->creator->name }}</span>
                        </p>
                        @if (auth()->id() !== $event->creator->id)
                            <details class="person-menu">
                                <summary aria-label="Actions for {{ $event->creator->name }}"><x-ui.icon name="more-horizontal" class="h-5 w-5" /></summary>
                                @include('players.partials.actions', ['player' => $event->creator, 'prefix' => 'host'])
                            </details>
                        @endif
                    </div>
                    <x-ui.game-tags :event="$event" class="mt-3" />
                </article>

                @unless ($event->isPoll())
                    <section class="game-going">
                        <h2 class="font-display text-3xl font-normal uppercase leading-none tracking-tight text-ink">{{ "Who's going" }}</h2>
                        <details class="going-fold">
                            <summary class="going-summary">
                                <span class="avatar-stack" aria-hidden="true">
                                    @foreach ($groups['going']['people']->take(5) as $person)
                                        <x-ui.avatar :name="$person->name" :user="$person" size="meta" />
                                    @endforeach
                                </span>
                                <span class="text-base font-extrabold text-ink">{{ $event->playersLabel() }}</span>
                            </summary>
                            <div class="going-list">
                                @if ($groups['going']['people']->isEmpty())
                                    <p class="text-base text-ink-muted">No one yet. Be the first in.</p>
                                @else
                                    <ul class="space-y-3">
                                        @foreach ($groups['going']['people'] as $person)
                                            <li @class(['person-row', 'motion-avatar' => $justJoined && $person->is(auth()->user())])>
                                                <x-ui.avatar :name="$person->name" :user="$person" />
                                                <div class="min-w-0 flex-1">
                                                    <a href="{{ route('players.show', $person) }}" class="block truncate text-base font-medium text-ink">{{ $person->name }}</a>
                                                    <div class="mt-1 flex flex-wrap gap-1">
                                                        @if ($person->sportLevelLabel($event->sportSelection()))
                                                            <x-ui.badge tone="neutral" class="px-2 py-0.5" data-player-level="{{ $person->sportLevel($event->sportSelection()) }}">{{ $person->sportLevelLabel($event->sportSelection()) }}</x-ui.badge>
                                                        @endif
                                                        <x-ui.badge tone="neutral" class="px-2 py-0.5" data-attendance="{{ $person->attendanceLabel() }}">{{ $person->attendanceLabel() }}</x-ui.badge>
                                                    </div>
                                                </div>
                                                @if (auth()->id() !== $person->id)
                                                    <details class="person-menu">
                                                        <summary aria-label="Actions for {{ $person->name }}"><x-ui.icon name="more-horizontal" class="h-5 w-5" /></summary>
                                                        @include('players.partials.actions', ['player' => $person, 'prefix' => 'going'])
                                                    </details>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif

                                @foreach (['waitlist', 'maybe', 'not_going'] as $key)
                                    @continue($groups[$key]['people']->isEmpty())
                                    <div class="mt-4 space-y-2">
                                        <p class="text-sm font-semibold uppercase tracking-wide text-ink-muted">{{ $groups[$key]['label'] }} · {{ $groups[$key]['people']->count() }}</p>
                                        <ul class="space-y-2">
                                            @foreach ($groups[$key]['people'] as $person)
                                                <li class="person-row">
                                                    <x-ui.avatar :name="$person->name" :user="$person" />
                                                    @if ($key === 'waitlist')
                                                        <span>{{ $loop->iteration }}.</span>
                                                    @endif
                                                    <a href="{{ route('players.show', $person) }}" class="min-w-0 flex-1 font-medium text-ink">{{ $person->name }}</a>
                                                    @if (auth()->id() !== $person->id)
                                                        <details class="person-menu">
                                                            <summary aria-label="Actions for {{ $person->name }}"><x-ui.icon name="more-horizontal" class="h-5 w-5" /></summary>
                                                            @include('players.partials.actions', ['player' => $person, 'prefix' => $key])
                                                        </details>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    </section>
                @endunless

                <div class="game-venue">
                    @include('events.partials.venue')
                </div>

                @include('events.partials.share')
            </div>

            <aside class="game-rail">
                @if ($userStatus === 'expired')
                    <p class="text-base text-ink-muted" role="status" data-request-expired="1">Request expired</p>
                @endif

                @if ($event->isPoll())
                    <div class="game-poll">
                        @include('events.partials.time-poll')
                    </div>
                @else
                    <div class="join-card">
                        <div class="detail-join">
                            <div>
                                <strong>{{ $event->playersLabel() }}</strong>
                                <span class="block">{{ $offerWaitlist ? 'It\'s full' : ($event->spotsLeftLabel() ?? 'Open') }}</span>
                            </div>
                            @if ($rsvpSettled)
                                <div @class(['relative inline-flex min-h-11 items-center justify-center gap-2 rounded-control bg-success-soft px-4 text-sm font-extrabold text-success', 'motion-pop motion-joined' => $justJoined]) role="status">
                                    @if ($rsvpLabel === "You're in")
                                        @if ($justJoined)
                                            <span class="motion-burst text-success" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span></span>
                                        @endif
                                        <x-ui.icon name="check" class="h-4 w-4" />
                                    @endif
                                    {{ $rsvpLabel }}
                                </div>
                            @endif
                        </div>
                        <x-ui.card class="space-y-3">
                            <h2 class="font-display text-2xl font-normal uppercase text-ink">Are you in?</h2>
                            @if ($offerWaitlist)
                                <p class="text-base text-warn">It's full. Join the waitlist, or say maybe.</p>
                                @if ($userStatus === 'waitlist')
                                    <p class="text-base text-ink">{{ 'You\'re '.$event->waitlistPosition(auth()->user()).' on the waitlist.' }}</p>
                                @endif
                            @endif
                            <x-ui.error :messages="$errors->get('status')" />
                            @if ($userStatus === 'maybe')
                                <p class="text-base text-ink-muted">You're a maybe.</p>
                            @elseif ($userStatus === 'not_going')
                                <p class="text-base text-ink-muted">You said not going.</p>
                            @endif
                            <form id="rsvp-form" method="POST" action="{{ route('events.rsvp', $event) }}" class="space-y-2">
                                @csrf
                                @unless ($rsvpSettled)
                                    <x-ui.button type="submit" name="status" value="{{ $rsvpValue }}" block>{{ $rsvpLabel }}</x-ui.button>
                                @endunless
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach (['maybe' => 'Maybe', 'not_going' => 'Not going'] as $value => $label)
                                        <x-ui.button type="submit" name="status" value="{{ $value }}" variant="secondary" block class="px-2">{{ $label }}</x-ui.button>
                                    @endforeach
                                </div>
                            </form>
                        </x-ui.card>
                    </div>
                @endif

                @if ($event->isCreator(auth()->user()) && $event->canCallForPlayer())
                    <x-ui.card class="space-y-3">
                        <form method="POST" action="{{ route('events.player-call', $event) }}">
                            @csrf
                            <input type="hidden" name="needs_player" value="{{ $event->seekingPlayer() ? '0' : '1' }}">
                            <x-ui.button type="submit" variant="secondary" block aria-pressed="{{ $event->seekingPlayer() ? 'true' : 'false' }}">Need a player</x-ui.button>
                        </form>
                        <x-ui.error :messages="$errors->get('needs_player')" />
                        @if ($event->seekingPlayer())
                            <p class="text-base text-ink">{{ $event->playerCallText() }}</p>
                            <x-ui.button type="button" variant="secondary" block data-copy-link="{{ $event->playerCallText() }}" aria-label="Copy">
                                Copy
                                <span data-copy-label hidden>Copied!</span>
                            </x-ui.button>
                            <x-ui.button
                                type="button"
                                variant="secondary"
                                block
                                data-native-share
                                hidden
                                data-share-title="{{ $event->title }}"
                                data-share-text="{{ $event->playerCallText() }}"
                                data-share-url=""
                                aria-label="Share"
                            >Share</x-ui.button>
                        @endif
                    </x-ui.card>
                @endif

                @if ($event->isCreator(auth()->user()))
                    <details class="game-manage">
                        <summary class="manage-summary">
                            <x-ui.icon name="settings" class="h-5 w-5 shrink-0 text-orange" />
                            <span>Manage game</span>
                            <x-ui.icon name="chevron-down" class="manage-chevron h-5 w-5 shrink-0 text-ink-faint" />
                        </summary>
                        <div class="manage-body">
                            <div class="action-stack">
                                <x-ui.button variant="secondary" :href="route('events.edit', $event)" block>Edit game</x-ui.button>
                                @unless ($event->isPoll())
                                    <form method="POST" action="{{ route('events.repeat', $event) }}">
                                        @csrf
                                        <x-ui.button type="submit" variant="secondary" block>Same time next week</x-ui.button>
                                    </form>
                                @endunless
                                <form method="POST" action="{{ route('events.destroy', $event) }}" onsubmit="return confirm('Cancel this game?');">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" variant="danger" block>Cancel game</x-ui.button>
                                </form>
                            </div>
                            @unless ($event->isPoll())
                                @include('events.partials.roster')
                            @endunless
                        </div>
                    </details>
                @endif

                @include('events.partials.comments')
            </aside>
        </div>
    </div>

    @unless ($event->isPoll())
        <div class="game-sticky sticky-action fixed inset-x-0 z-40 border-t border-line bg-white p-3" style="bottom: calc(3.5rem + env(safe-area-inset-bottom))">
            @if ($rsvpSettled)
                <form method="POST" action="{{ route('events.comments.store', $event) }}" class="chat-compose" x-data="{ n: 0 }">
                    @csrf
                    <label class="sr-only" for="sticky-chat">Message</label>
                    <input id="sticky-chat" name="body" type="text" maxlength="1000" placeholder="Message" class="chat-input" x-on:input="n = Array.from($event.target.value).length">
                    <span class="chat-count" x-text="n + '/1000'">0/1000</span>
                    <button type="submit" class="chat-send" aria-label="Send">
                        <x-ui.icon name="send" class="h-5 w-5" />
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('events.rsvp', $event) }}" class="sticky-rsvp">
                    @csrf
                    <x-ui.button type="submit" name="status" value="{{ $rsvpValue }}" block>{{ $rsvpLabel }}</x-ui.button>
                    <details class="rsvp-more">
                        <summary aria-label="More replies">More</summary>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (['maybe' => 'Maybe', 'not_going' => 'Not going'] as $value => $label)
                                <x-ui.button type="submit" name="status" value="{{ $value }}" variant="secondary" block class="px-2">{{ $label }}</x-ui.button>
                            @endforeach
                        </div>
                    </details>
                </form>
            @endif
        </div>
        <div class="h-16 game-sticky-spacer" aria-hidden="true"></div>
    @endunless
</x-app-layout>
