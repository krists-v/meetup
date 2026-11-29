@php
    $selectedSport = old('sport', $editing ? $event->sportSelection() : ($fallbackSport ?? 'football'));
    $selectedSetting = old('setting', $editing ? ($event->setting ?: App\Models\Event::defaultSetting($selectedSport)) : App\Models\Event::defaultSetting($selectedSport));
    $selectedLevel = old('level', $editing ? ($event->level ?? 'all') : 'all');
    $selectedLevel = $selectedLevel ?: 'all';
@endphp

<div class="form-line">
    <span class="form-kicker" id="setting-label">Indoors or outdoors</span>
<fieldset class="chip-set" aria-labelledby="setting-label" x-on:change="setting = $event.target.value">
        @foreach (['indoor' => 'Indoors', 'outdoor' => 'Outdoors'] as $value => $label)
            <div>
                <input id="setting-{{ $value }}" type="radio" name="setting" value="{{ $value }}" class="peer sr-only" @checked($selectedSetting === $value) />
                <x-ui.chip :for="'setting-'.$value">
                    <x-ui.icon :name="$value === 'indoor' ? 'home' : 'sun'" class="h-4 w-4" />
                    {{ $label }}
                </x-ui.chip>
            </div>
        @endforeach
    </fieldset>
    <x-ui.error :messages="$errors->get('setting')" />
</div>

<div class="form-line top">
    <span class="form-kicker" id="level-label">Level</span>
<fieldset aria-labelledby="level-label" x-on:change="level = $event.target.value">
    <div class="chip-set">
        <div>
            <input id="level-all" type="radio" name="level" value="all" class="peer sr-only" @checked($selectedLevel === 'all') />
            <x-ui.chip for="level-all">All levels</x-ui.chip>
        </div>
        @foreach (App\Models\Event::LEVELS as $value => $label)
            <div>
                <input id="level-{{ $value }}" type="radio" name="level" value="{{ $value }}" class="peer sr-only" @checked($selectedLevel === $value) />
                <x-ui.chip :for="'level-'.$value">{{ $label }}</x-ui.chip>
            </div>
        @endforeach
    </div>
    <p class="form-note">All levels means beginners are welcome.</p>
    <x-ui.error :messages="$errors->get('level')" />
</fieldset>
</div>
