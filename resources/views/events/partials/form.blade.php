@php
    $editing = isset($event);
    $polling = $editing && $event->isPoll();
    $oldOptions = array_values(old('options', ['', '']));
    if (count($oldOptions) < 2) {
        $oldOptions = array_pad($oldOptions, 2, '');
    }
    $favorites = auth()->user()?->favorite_sports ?? [];
    $favorite = $favorites[0] ?? null;
    $fallbackSport = is_string($favorite) && array_key_exists($favorite, App\Models\Event::SPORTS) ? $favorite : 'football';
    $defaultWhen = now()->addDay()->setTime(18, 0)->format('Y-m-d\TH:i');
    $when = old('event_date', $editing && ! $polling ? $event->event_date->format('Y-m-d\TH:i') : $defaultWhen);
    $stepsFor = [
        'title' => 1,
        'sport' => 1,
        'custom_sport' => 1,
        'schedule_type' => 2,
        'event_date' => 2,
        'options' => 2,
        'location' => 2,
        'place_id' => 2,
        'max_participants' => 3,
        'level' => 3,
        'price' => 3,
        'setting' => 3,
        'photo' => 3,
        'description' => 3,
        'visibility' => 3,
        'come_solo' => 3,
    ];
    $startStep = 1;
    foreach ($errors->keys() as $key) {
        $base = explode('.', $key)[0];
        if (isset($stepsFor[$base])) {
            $startStep = $stepsFor[$base];
            break;
        }
    }
    $selectedSport = old('sport', $editing ? $event->sportSelection() : $fallbackSport);
    $selectedLevel = old('level', $editing ? ($event->level ?? 'all') : 'all') ?: 'all';
    $selectedSetting = old('setting', $editing ? ($event->setting ?: App\Models\Event::defaultSetting($selectedSport)) : App\Models\Event::defaultSetting($selectedSport));
    $submit = $editing ? 'Save' : 'Start the game';
    $config = [
        'step' => $startStep,
        'schedule' => old('schedule_type', $polling ? 'poll' : 'fixed'),
        'times' => $oldOptions,
        'title' => old('title', $editing ? $event->title : ''),
        'sport' => $selectedSport,
        'sports' => App\Models\Event::SPORTS,
        'levels' => ['all' => 'All levels'] + App\Models\Event::LEVELS,
        'when' => $when,
        'location' => old('location', $editing ? $event->location : ''),
        'spots' => old('max_participants', $editing ? $event->max_participants : ''),
        'level' => $selectedLevel,
        'setting' => $selectedSetting,
        'price' => old('price', $editing ? $event->price : ''),
        'notes' => old('description', $editing ? $event->description : ''),
        'photoUrl' => $editing && filled($event->photo_path) ? $event->photoUrl() : '',
        'polling' => $polling,
    ];
    $moreOpen = $errors->hasAny(['setting', 'level', 'price', 'description', 'photo', 'come_solo'])
        || filled(old('price'))
        || filled(old('description'))
        || ($editing && (filled($event->price) || filled($event->description) || filled($event->photo_path) || ($event->level && $event->level !== 'all') || ! $event->come_solo));
@endphp

<form
    id="game-form"
    method="POST"
    action="{{ $editing ? route('events.update', $event) : route('events.store') }}"
    enctype="multipart/form-data"
    class="game-steps"
    data-start-step="{{ $startStep }}"
    x-data="gameForm(@js($config))"
    x-on:located="location = $event.detail"
>
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <ol class="tab-row step-bar" aria-label="Progress">
        @foreach ([1 => 'Activity', 2 => 'When', 3 => 'Details', 4 => 'Preview'] as $number => $name)
            <li>
                <button
                    type="button"
                    class="choice-pill"
                    x-on:click="step = {{ $number }}"
                    :class="step === {{ $number }} ? 'is-current' : (step > {{ $number }} ? 'is-done' : '')"
                    :aria-current="step === {{ $number }} ? 'step' : false"
                >{{ $number }} {{ $name }}</button>
            </li>
        @endforeach
    </ol>

    <section class="step-card" data-step="1" x-show="step === 1" @if ($startStep !== 1) x-cloak @endif>
        <header class="step-head">
            <h2 class="font-display text-2xl font-normal uppercase text-ink">Activity</h2>
            <p>What are you playing?</p>
        </header>
        <div class="form-line">
            <label class="form-kicker" for="title">Name</label>
            <x-ui.field
                bare
                id="title"
                name="title"
                label="Name"
                placeholder="Thursday padel"
                :max="255"
                required
                autofocus
                x-model="title"
                :value="old('title', $editing ? $event->title : '')"
                :messages="$errors->get('title')"
            />
        </div>
        @include('events.partials.sport-picker')
        @include('events.partials.step-actions')
    </section>

    <section class="step-card" data-step="2" x-show="step === 2" @if ($startStep !== 2) x-cloak @endif>
        <header class="step-head">
            <h2 class="font-display text-2xl font-normal uppercase text-ink">When and where</h2>
            <p>Pick a time and a place.</p>
        </header>
        @if ($polling)
            <p class="rounded-control bg-warn-soft px-3 py-2 text-base text-warn">People are still picking a time. Set one from the game page.</p>
        @else
            <div class="form-line">
                <span class="form-kicker" id="when-label">When</span>
                <div class="when-line">
                    <div class="segment" role="group" aria-label="Quick picks">
                        <button type="button" class="choice-pill" x-on:click="setWhen('tonight')">Tonight</button>
                        <button type="button" class="choice-pill" x-on:click="setWhen('tomorrow')">Tomorrow</button>
                        <button type="button" class="choice-pill" x-on:click="setWhen('sat')">Sat</button>
                        <button type="button" class="choice-pill" x-on:click="setWhen('sun')">Sun</button>
                    </div>
                    @unless ($editing)
                        <span class="when-rule" aria-hidden="true"></span>
                        <div class="segment" role="radiogroup" aria-label="How the time is set">
                            <input id="schedule-fixed" type="radio" name="schedule_type" value="fixed" class="sr-only" x-model="schedule" @checked(old('schedule_type', 'fixed') === 'fixed') />
                            <label class="choice-pill" for="schedule-fixed">Set a time</label>
                            <input id="schedule-poll" type="radio" name="schedule_type" value="poll" class="sr-only" x-model="schedule" @checked(old('schedule_type') === 'poll') />
                            <label class="choice-pill" for="schedule-poll">Let people pick</label>
                        </div>
                    @endunless
                </div>
            </div>

            <div x-show="schedule !== 'poll'" @if (old('schedule_type') === 'poll') x-cloak @endif>
                <div class="form-line">
                    <label class="form-kicker" for="event_date">Time</label>
                    <x-ui.field
                        bare
                        id="event_date"
                        name="event_date"
                        type="datetime-local"
                        label="Time"
                        placeholder="Pick a date and time"
                        x-model="when"
                        :value="$when"
                        x-bind:required="schedule !== 'poll'"
                        :messages="$errors->get('event_date')"
                    />
                </div>
            </div>

            @unless ($editing)
                <div x-show="schedule === 'poll'" @unless (old('schedule_type') === 'poll') x-cloak @endunless class="form-line top">
                    <span class="form-kicker">Times</span>
                    <div class="stack">
                        <template x-for="(time, index) in times" :key="index">
                            <input class="field-input" type="datetime-local" placeholder="Pick a date and time" aria-label="Pick a date and time" x-model="times[index]" x-bind:name="'options[' + index + ']'" />
                        </template>
                        <button type="button" class="text-add" x-on:click="times.push('')">Add another time</button>
                        <p class="form-note">Add at least two different times.</p>
                        <x-ui.error :messages="$errors->get('options')" />
                    </div>
                </div>
            @endunless
        @endif

        <div
            x-data="placeSearch(@js(['location' => old('location', $editing ? $event->location : ''), 'placeId' => old('place_id', $editing ? $event->place_id : '')]))"
            x-on:keydown="onKeydown($event)"
        >
            <input type="hidden" name="place_id" x-bind:value="placeId">
            <input type="hidden" name="place_session" x-bind:value="session">
            <div class="form-line">
                <label class="form-kicker" for="location">Place</label>
                <x-ui.field
                    bare
                    id="location"
                    name="location"
                    label="Place"
                    placeholder="Court, lane, or park"
                    required
                    autocomplete="off"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-controls="place-results"
                    x-model="query"
                    x-on:input="onInput()"
                    x-bind:aria-expanded="open ? 'true' : 'false'"
                    :value="old('location', $editing ? $event->location : '')"
                    :messages="$errors->get('location')"
                />
            </div>
            <ul id="place-results" x-show="open" x-cloak role="listbox" class="place-list">
                <template x-for="(place, index) in results" :key="place.id">
                    <li>
                        <button type="button" role="option" class="min-h-11 w-full px-3 py-2 text-start hover:bg-mist" x-bind:class="index === active ? 'bg-mist' : ''" x-bind:aria-selected="index === active ? 'true' : 'false'" x-on:click="pick(place)" x-on:mouseenter="active = index">
                            <span class="block text-base font-medium text-ink" x-text="place.name"></span>
                            <span class="block text-sm text-ink-muted" x-show="place.address" x-text="place.address"></span>
                        </button>
                    </li>
                </template>
            </ul>
        </div>
        @include('events.partials.step-actions')
    </section>

    <section class="step-card" data-step="3" x-show="step === 3" @if ($startStep !== 3) x-cloak @endif>
        <header class="step-head">
            <h2 class="font-display text-2xl font-normal uppercase text-ink">Details</h2>
            <p>How many spots, and who can see it.</p>
        </header>
        <div class="form-line">
            <label class="form-kicker" for="max_participants">Spots</label>
            <div class="mini-stepper">
                <button type="button" x-on:click="nudge(-1)" aria-label="Fewer spots">−</button>
                <input id="max_participants" name="max_participants" type="number" min="2" inputmode="numeric" placeholder="Any" x-model="spots" value="{{ old('max_participants', $editing ? $event->max_participants : '') }}">
                <button type="button" x-on:click="nudge(1)" aria-label="More spots">+</button>
            </div>
        </div>
        <x-ui.error :messages="$errors->get('max_participants')" />

        <div class="form-line">
            <span class="form-kicker" id="visibility-label">Who</span>
            <fieldset class="chip-set" aria-labelledby="visibility-label">
                @foreach (['public' => 'Public', 'private' => 'Private'] as $value => $label)
                    <div>
                        <input id="visibility-{{ $value }}" type="radio" name="visibility" value="{{ $value }}" class="peer sr-only" @checked(old('visibility', $editing ? $event->visibility : 'public') === $value) />
                        <x-ui.chip :for="'visibility-'.$value">{{ $label }}</x-ui.chip>
                    </div>
                @endforeach
            </fieldset>
        </div>
        <x-ui.error :messages="$errors->get('visibility')" />

        <details class="more-fold" @if ($moreOpen) open @endif>
            <summary>More options</summary>
            <div class="more-body">
                @include('events.partials.activity-options')
                <div class="form-line">
                    <label class="form-kicker" for="price">Total cost</label>
                    <x-ui.field
                        bare
                        id="price"
                        name="price"
                        type="number"
                        label="Total cost"
                        min="0"
                        step="0.01"
                        inputmode="decimal"
                        placeholder="0"
                        x-model="price"
                        :value="old('price', $editing ? $event->price : '')"
                        :messages="$errors->get('price')"
                    />
                </div>
                <div class="form-line top">
                    <label class="form-kicker" for="photo">Cover photo</label>
                    <div>
                        @if ($editing && filled($event->photo_path))
                            <x-ui.checkbox name="remove_photo" value="1" :checked="(bool) old('remove_photo')">Remove photo</x-ui.checkbox>
                        @endif
                        <label class="file-row" for="photo">
                            <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp,image/gif" x-on:change="previewPhoto($event)">
                            <span x-show="! photoUrl">Add a photo</span>
                            <img x-show="photoUrl" @if (! $config['photoUrl']) x-cloak @endif x-bind:src="photoUrl" alt="">
                        </label>
                        <x-ui.error :messages="$errors->get('photo')" />
                    </div>
                </div>
                <div class="form-line top">
                    <label class="form-kicker" for="description">Notes</label>
                    <x-ui.field
                        bare
                        id="description"
                        name="description"
                        type="textarea"
                        label="Notes"
                        placeholder="Bring a ball. Meet by the door."
                        :max="1000"
                        rows="3"
                        x-model="notes"
                        :value="old('description', $editing ? $event->description : '')"
                        :messages="$errors->get('description')"
                    />
                </div>
                <input type="hidden" name="come_solo" value="0">
                <x-ui.checkbox name="come_solo" value="1" :checked="(string) old('come_solo', $editing ? (int) $event->come_solo : 1) === '1'">Solo players welcome</x-ui.checkbox>
            </div>
        </details>
        @include('events.partials.step-actions')
    </section>

    <section class="step-card" data-step="4" x-show="step === 4" @if ($startStep !== 4) x-cloak @endif>
        <header class="step-head">
            <h2 class="font-display text-2xl font-normal uppercase text-ink">Preview</h2>
            <p>This is the card people will see.</p>
        </header>
        <article class="game-card preview-card text-ink border-line bg-white">
            <div class="game-photo">
                <img x-show="photoUrl" @if (! $config['photoUrl']) x-cloak @endif x-bind:src="photoUrl" alt="">
                <div class="preview-fallback" x-show="! photoUrl" @if ($config['photoUrl']) x-cloak @endif x-text="sports[sport] || 'Game'"></div>
            </div>
            <div class="game-info">
                <div class="game-date" x-text="whenText()"></div>
                <h3 x-text="title || 'Thursday padel'"></h3>
                <p class="game-place">
                    <x-ui.icon name="map-pin" class="h-4 w-4" />
                    <span class="truncate" x-text="location || 'A place near you'"></span>
                </p>
                <p class="game-meta" x-text="levels[level] || 'All levels'"></p>
                <p class="going" x-text="spots ? ('0 / ' + spots + ' players') : 'Open'"></p>
            </div>
        </article>
        @include('events.partials.step-actions')
    </section>
</form>
