<div class="filter-group">
    <p class="filter-label" id="kind-{{ $sheetId }}">Kind of game</p>
    <div class="filter-segments" role="group" aria-labelledby="kind-{{ $sheetId }}">
        <x-ui.chip :href="$url(['category' => null])" :selected="$filters->category === null">All</x-ui.chip>
        @foreach (App\Models\Event::CATEGORIES as $value => $label)
            <x-ui.chip :href="$url(['category' => $value])" :selected="$filters->category === $value">{{ $label }}</x-ui.chip>
        @endforeach
    </div>
</div>

<div class="filter-group">
    <p class="filter-label" id="setting-{{ $sheetId }}">Indoors or outdoors</p>
    <div class="filter-segments" role="group" aria-labelledby="setting-{{ $sheetId }}">
        <x-ui.chip :href="$url(['setting' => null])" :selected="$filters->setting === null">All</x-ui.chip>
        <x-ui.chip :href="$url(['setting' => 'indoor'])" :selected="$filters->setting === 'indoor'">Indoors</x-ui.chip>
        <x-ui.chip :href="$url(['setting' => 'outdoor'])" :selected="$filters->setting === 'outdoor'">Outdoors</x-ui.chip>
    </div>
</div>

<div class="filter-group">
    <p class="filter-label" id="level-{{ $sheetId }}">Level</p>
    <div class="filter-segments" role="group" aria-labelledby="level-{{ $sheetId }}">
        <x-ui.chip :href="$url(['level' => 'any'])" :selected="$filters->level === null">Any</x-ui.chip>
        <x-ui.chip :href="$url(['level' => 'all'])" :selected="$filters->level === 'all'">All levels</x-ui.chip>
        @foreach (App\Models\Event::LEVELS as $value => $label)
            <x-ui.chip :href="$url(['level' => $value])" :selected="$filters->level === $value">{{ $label }}</x-ui.chip>
        @endforeach
    </div>
</div>
