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

        <div class="game-top mt-4">
            <div class="game-hero-photo">
                <img src="{{ $event->photoUrl() }}" alt="{{ $event->sportLabel() }}" />
                <x-ui.image-pill :label="$event->sportLabel()" />
                <x-ui.status-pill :event="$event" />
            </div>

            <article class="min-w-0">
                <div class="eyebrow dark-eyebrow">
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
                @if ($event->description)
                    <p class="detail-description whitespace-pre-line">{{ $event->description }}</p>
                @endif

                <div class="mt-6 space-y-1 border-y border-line py-2">
                    @if ($event->isPoll())
                        <x-ui.info-row variant="time">{{ $event->whenLabel() }}</x-ui.info-row>
                    @else
                        <x-ui.info-row variant="date">{{ $event->whenLabel() }}</x-ui.info-row>
                    @endif
                    @unless (filled($event->place_id))
                        <x-ui.info-row variant="place" :href="$event->mapUrl()">{{ $event->location }}</x-ui.info-row>
                        @include('events.partials.map')
                    @endunless
                    <x-ui.info-row variant="spots">
                        <span @class(['motion-tick' => $justJoined])>{{ $event->playersLabel() }}</span>
                    </x-ui.info-row>
                    <x-ui.info-row variant="level">{{ $event->levelLabel() }}</x-ui.info-row>
                    <x-ui.info-row :variant="$event->isIndoor() ? 'indoor' : 'outdoor'">
                        {{ $event->isIndoor() ? 'Indoors' : 'Outdoors' }}
                    </x-ui.info-row>
                </div>

                @include('events.partials.venue', ['spaced' => true])

                <div class="mt-5 flex items-center gap-3">
                    <x-ui.avatar :name="$event->creator->name" :user="$event->creator" />
                    <div class="min-w-0">
                        <p class="truncate text-sm font-extrabold text-ink">{{ $event->hostShowUpLabel() ?? 'Hosted by '.$event->creator->name }}</p>
                        <p class="text-xs text-ink-muted">Hosting this game</p>
                    </div>
                </div>
                <x-ui.game-tags :event="$event" class="mt-4" />

                @if ($event->priceLabel())
                    <p class="mt-4 text-2xl font-extrabold text-ink">{{ $event->priceLabel() }}</p>
                @endif
            </article>
        </div>

        <div class="game-layout">
            <div class="game-more min-w-0 space-y-4">
                @unless ($event->isPoll())
                    <x-ui.section title="Who's going">
                        <x-ui.card class="space-y-4">
                            @if ($groups['going']['people']->isEmpty())
                                <p class="text-base text-ink-muted">No one yet. Be the first in.</p>
                            @else
                                <ul class="space-y-4">
                                    @foreach ($groups['going']['people'] as $person)
                                        <li @class(['space-y-2', 'motion-avatar' => $justJoined && $person->is(auth()->user())])>
                                            <div class="flex items-center gap-3">
                                                <x-ui.avatar :name="$person->name" :user="$person" />
                                                <div class="min-w-0">
                                                    <a href="{{ route('players.show', $person) }}" class="block truncate text-base font-medium text-ink">{{ $person->name }}</a>
                                                    <div class="mt-1 flex flex-wrap gap-1">
                                                        @if ($person->sportLevelLabel($event->sportSelection()))
                                                            <x-ui.badge tone="neutral" class="px-2 py-0.5" data-player-level="{{ $person->sportLevel($event->sportSelection()) }}">{{ $person->sportLevelLabel($event->sportSelection()) }}</x-ui.badge>
                                                        @endif
                                                        <x-ui.badge tone="neutral" class="px-2 py-0.5" data-attendance="{{ $person->attendanceLabel() }}">{{ $person->attendanceLabel() }}</x-ui.badge>
                                                    </div>
                                                </div>
                                            </div>
                                            @include('players.partials.actions', ['player' => $person, 'prefix' => 'going'])
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            @foreach (['waitlist', 'maybe', 'not_going'] as $key)
                                @continue($groups[$key]['people']->isEmpty())
                                <div class="space-y-2">
                                    <p class="text-sm font-semibold uppercase tracking-wide text-ink-muted">{{ $groups[$key]['label'] }} · {{ $groups[$key]['people']->count() }}</p>
                                    <ul class="space-y-2">
                                        @foreach ($groups[$key]['people'] as $person)
                                            <li class="space-y-2 text-base text-ink">
                                                <div class="flex min-h-11 items-center gap-2">
                                                    <x-ui.avatar :name="$person->name" :user="$person" />
                                                    @if ($key === 'waitlist')
                                                        {{ $loop->iteration }}.
                                                    @endif
                                                    <a href="{{ route('players.show', $person) }}" class="font-medium">{{ $person->name }}</a>
                                                </div>
                                                @include('players.partials.actions', ['player' => $person, 'prefix' => $key])
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </x-ui.card>
                    </x-ui.section>
                @endunless

                @if ($event->isCreator(auth()->user()))
                    @include('events.partials.roster')
                @endif

                @include('events.partials.comments')
            </div>

            <aside class="game-side min-w-0 space-y-4">
                @if ($userStatus === 'expired')
                    <p class="text-base text-ink-muted" role="status" data-request-expired="1">Request expired</p>
                @endif

                @if ($event->isPoll())
                    @include('events.partials.time-poll')
                @else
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
                                <div class="hidden sm:block">
                                    <x-ui.button type="submit" name="status" value="{{ $rsvpValue }}" block>{{ $rsvpLabel }}</x-ui.button>
                                </div>
                            @endunless
                            <div class="grid grid-cols-2 gap-2">
                                @foreach (['maybe' => 'Maybe', 'not_going' => 'Not going'] as $value => $label)
                                    <x-ui.button
                                        type="submit"
                                        name="status"
                                        value="{{ $value }}"
                                        variant="secondary"
                                        block
                                        class="px-2"
                                    >{{ $label }}</x-ui.button>
                                @endforeach
                            </div>
                        </form>
                    </x-ui.card>
                @endif

                <x-ui.card class="space-y-3">
                    <h2 class="font-display text-2xl font-normal uppercase text-ink">Host</h2>
                    <div class="flex items-center gap-3">
                        <x-ui.avatar :name="$event->creator->name" :user="$event->creator" />
                        <div class="min-w-0">
                            <a href="{{ route('players.show', $event->creator) }}" class="block truncate text-base font-semibold text-ink">{{ $event->creator->name }}</a>
                            <p class="text-base text-ink-muted">Hosting this game</p>
                        </div>
                    </div>
                    @include('players.partials.actions', ['player' => $event->creator, 'prefix' => 'host'])
                    @if ($event->isCreator(auth()->user()))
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
                    @endif
                </x-ui.card>

                @include('events.partials.share')
            </aside>
        </div>
    </div>

    @unless ($event->isPoll() || $rsvpSettled)
        <div class="sticky-action fixed inset-x-0 z-40 border-t border-line bg-white p-3 sm:hidden" style="bottom: calc(3.5rem + env(safe-area-inset-bottom))">
            <x-ui.button type="submit" form="rsvp-form" name="status" value="{{ $rsvpValue }}" block>{{ $rsvpLabel }}</x-ui.button>
        </div>
        <div class="h-16 sm:hidden" aria-hidden="true"></div>
    @endunless
</x-app-layout>
