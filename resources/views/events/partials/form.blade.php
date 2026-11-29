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

    <ol class="step-bar" aria-label="Progress">
        @foreach ([1 => 'Activity', 2 => 'When', 3 => 'Details', 4 => 'Preview'] as $number => $name)
            <li :class="step === {{ $number }} ? 'is-current' : (step > {{ $number }} ? 'is-done' : '')">
                <button type="button" x-on:click="step = {{ $number }}" :aria-current="step === {{ $number }} ? 'step' : false">{{ $number }} {{ $name }}</button>
            </li>
        @endforeach
    </ol>

    <section class="step-panel" x-show="step === 1" @if ($startStep !== 1) x-cloak @endif>
        <h2 class="font-display text-2xl font-normal uppercase text-ink">Activity</h2>
        <p class="text-base text-ink-muted">A short name people will recognise.</p>
        <x-ui.field
            id="title"
            name="title"
            label="Name"
            icon="sparkles"
            placeholder="Thursday padel"
            hint="The name people see on the game."
            :max="255"
            required
            autofocus
            x-model="title"
            :value="old('title', $editing ? $event->title : '')"
            :messages="$errors->get('title')"
        />
        @include('events.partials.sport-picker')
    </section>

    <section class="step-panel" x-show="step === 2" @if ($startStep !== 2) x-cloak @endif>
        <h2 class="font-display text-2xl font-normal uppercase text-ink">When and where</h2>
        <p class="text-base text-ink-muted">An evening works for most people.</p>
        @if ($polling)
            <p class="rounded-control bg-warn-soft px-3 py-2 text-base text-warn">People are still picking a time. Set one from the game page. Everything else can still change.</p>
        @else
            @unless ($editing)
                <fieldset class="space-y-2">
                    <legend class="text-base font-medium text-ink">The time</legend>
                    <div class="flex flex-wrap gap-2">
                        <div>
                            <input id="schedule-fixed" type="radio" name="schedule_type" value="fixed" class="peer sr-only" x-model="schedule" @checked(old('schedule_type', 'fixed') === 'fixed') />
                            <x-ui.chip for="schedule-fixed">Set a time</x-ui.chip>
                        </div>
                        <div>
                            <input id="schedule-poll" type="radio" name="schedule_type" value="poll" class="peer sr-only" x-model="schedule" @checked(old('schedule_type') === 'poll') />
                            <x-ui.chip for="schedule-poll">Let people pick</x-ui.chip>
                        </div>
                    </div>
                </fieldset>
            @endunless

            <div x-show="schedule !== 'poll'" @if (old('schedule_type') === 'poll') x-cloak @endif class="space-y-3">
                <div class="quick-row" role="group" aria-label="Quick picks">
                    <button type="button" class="quick-chip" x-on:click="setWhen('tonight')">Tonight</button>
                    <button type="button" class="quick-chip" x-on:click="setWhen('tomorrow')">Tomorrow</button>
                    <button type="button" class="quick-chip" x-on:click="setWhen('sat')">Sat</button>
                    <button type="button" class="quick-chip" x-on:click="setWhen('sun')">Sun</button>
                </div>
                <x-ui.field
                    id="event_date"
                    name="event_date"
                    type="datetime-local"
                    label="Date and time"
                    icon="calendar"
                    hint="Tonight, or whenever people can make it."
                    x-model="when"
                    :value="$when"
                    x-bind:required="schedule !== 'poll'"
                    :messages="$errors->get('event_date')"
                />
            </div>

            @unless ($editing)
                <div x-show="schedule === 'poll'" @unless (old('schedule_type') === 'poll') x-cloak @endunless class="space-y-3">
                    <p class="text-base font-medium text-ink">Times</p>
                    <template x-for="(time, index) in times" :key="index">
                        <input class="field-input" type="datetime-local" x-model="times[index]" x-bind:name="'options[' + index + ']'" />
                    </template>
                    <x-ui.button type="button" variant="ghost" block x-on:click="times.push('')">Add another time</x-ui.button>
                    <p class="text-base text-ink-muted">Add at least two different times.</p>
                    <x-ui.error :messages="$errors->get('options')" />
                </div>
            @endunless
        @endif

        <div
            class="space-y-2"
            x-data="placeSearch(@js(['location' => old('location', $editing ? $event->location : ''), 'placeId' => old('place_id', $editing ? $event->place_id : '')]))"
            x-on:keydown="onKeydown($event)"
        >
            <input type="hidden" name="place_id" x-bind:value="placeId">
            <input type="hidden" name="place_session" x-bind:value="session">
            <x-ui.field
                id="location"
                name="location"
                label="Place"
                icon="map-pin"
                placeholder="Court, lane, or park"
                hint="A real place. People open it in maps."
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
            <ul id="place-results" x-show="open" x-cloak role="listbox" class="overflow-hidden rounded-control border border-line bg-white shadow-lift">
                <template x-for="(place, index) in results" :key="place.id">
                    <li>
                        <button type="button" role="option" class="min-h-11 w-full px-3 py-2 text-start hover:bg-mist" x-bind:class="index === active ? 'bg-mist' : ''" x-bind:aria-selected="index === active ? 'true' : 'false'" x-on:click="pick(place)" x-on:mouseenter="active = index">
                            <span class="block text-base font-medium text-ink" x-text="place.name"></span>
                            <span class="block text-sm text-ink-muted" x-show="place.address" x-text="place.address"></span>
                        </button>
                    </li>
                </template>
            </ul>
            <div x-show="query.trim() !== ''" x-cloak>
                <x-ui.button type="button" variant="ghost" x-on:click="clear()">Clear</x-ui.button>
            </div>
        </div>
    </section>

    <section class="step-panel" x-show="step === 3" @if ($startStep !== 3) x-cloak @endif>
        <h2 class="font-display text-2xl font-normal uppercase text-ink">Details</h2>
        @include('events.partials.activity-options')

        <div class="spots-stepper">
            <button type="button" class="stepper-btn" x-on:click="nudge(-1)" aria-label="Fewer spots">−</button>
            <x-ui.field
                id="max_participants"
                name="max_participants"
                type="number"
                label="Spots"
                icon="users"
                hint="Leave this empty if anyone can join. Maybe is always fine."
                min="2"
                x-model="spots"
                :value="old('max_participants', $editing ? $event->max_participants : '')"
                :messages="$errors->get('max_participants')"
            />
            <button type="button" class="stepper-btn" x-on:click="nudge(1)" aria-label="More spots">+</button>
        </div>

        <x-ui.field
            id="price"
            name="price"
            type="number"
            label="Total cost"
            hint="The whole cost, in euros. We split it by the spots."
            min="0"
            step="0.01"
            inputmode="decimal"
            x-model="price"
            :value="old('price', $editing ? $event->price : '')"
            :messages="$errors->get('price')"
        />

        <div class="space-y-2">
            <p class="text-base font-medium text-ink" id="photo-label">Cover photo</p>
            @if ($editing && filled($event->photo_path))
                <x-ui.checkbox name="remove_photo" value="1" :checked="(bool) old('remove_photo')">Remove photo</x-ui.checkbox>
            @endif
            <label class="drop-zone" for="photo">
                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp,image/gif" x-on:change="previewPhoto($event)" aria-labelledby="photo-label">
                <img x-show="photoUrl" @if (! $config['photoUrl']) x-cloak @endif x-bind:src="photoUrl" alt="">
                <span x-show="! photoUrl" @if ($config['photoUrl']) x-cloak @endif>Drop a photo, or tap to add one</span>
            </label>
            <p class="text-base text-ink-muted">A picture of the place. Square works best.</p>
            <x-ui.error :messages="$errors->get('photo')" />
        </div>

        <x-ui.field
            id="description"
            name="description"
            type="textarea"
            label="Notes"
            placeholder="Bring a ball. Meet by the door."
            hint="Anything people should know before they show up."
            :max="1000"
            rows="3"
            x-model="notes"
            :value="old('description', $editing ? $event->description : '')"
            :messages="$errors->get('description')"
        />

        <fieldset class="space-y-2">
            <legend class="text-base font-medium text-ink">Who can see it</legend>
            <div class="flex flex-wrap gap-2">
                @foreach (['public' => 'Public', 'private' => 'Private'] as $value => $label)
                    <div>
                        <input id="visibility-{{ $value }}" type="radio" name="visibility" value="{{ $value }}" class="peer sr-only" @checked(old('visibility', $editing ? $event->visibility : 'public') === $value) />
                        <x-ui.chip :for="'visibility-'.$value">{{ $label }}</x-ui.chip>
                    </div>
                @endforeach
            </div>
            <p class="text-base text-ink-muted">Anyone can find a public game. A private one opens with the link.</p>
            <x-ui.error :messages="$errors->get('visibility')" />
        </fieldset>

        <input type="hidden" name="come_solo" value="0">
        <x-ui.checkbox name="come_solo" value="1" :checked="(string) old('come_solo', $editing ? (int) $event->come_solo : 1) === '1'">Solo players welcome</x-ui.checkbox>
    </section>

    <section class="step-panel" x-show="step === 4" @if ($startStep !== 4) x-cloak @endif>
        <h2 class="font-display text-2xl font-normal uppercase text-ink">Preview</h2>
        <p class="text-base text-ink-muted">This is the card people will see.</p>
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
                <p class="price-note" x-show="price !== ''" x-cloak x-text="price + ' €'"></p>
            </div>
        </article>
    </section>

    <div class="step-nav">
        <div x-show="step > 1" x-cloak>
            <x-ui.button type="button" variant="secondary" block x-on:click="back()">Back</x-ui.button>
        </div>
        <div class="hidden sm:block" x-show="step < 4">
            <x-ui.button type="button" block x-on:click="next()">Next</x-ui.button>
        </div>
        <div class="hidden sm:block" x-show="step === 4" @if ($startStep !== 4) x-cloak @endif>
            <x-ui.button type="submit" block>{{ $submit }}</x-ui.button>
        </div>
        <x-ui.button variant="ghost" :href="$editing ? route('events.show', $event) : route('dashboard')" block>Cancel</x-ui.button>
    </div>

    <div class="h-16 sm:hidden" aria-hidden="true"></div>
    <div class="sticky-action fixed inset-x-0 z-40 border-t border-line bg-white p-3 sm:hidden" style="bottom: calc(3.5rem + env(safe-area-inset-bottom))">
        <div x-show="step < 4">
            <x-ui.button type="button" block x-on:click="next()">Next</x-ui.button>
        </div>
        <div x-show="step === 4" @if ($startStep !== 4) x-cloak @endif>
            <x-ui.button type="submit" block>{{ $submit }}</x-ui.button>
        </div>
    </div>
</form>
