@php
    $url = fn (array $overrides = []) => route($route, $filters->parameters($overrides));
    $sheetId = 'filters-'.str_replace('.', '-', $route);
    $count = $filters->count();
    $resultCount = $resultCount ?? null;
    $showLabel = $resultCount === null
        ? 'Show games'
        : 'Show '.$resultCount.' '.\Illuminate\Support\Str::plural('game', $resultCount);
    $pills = [];

    if ($filters->category) {
        $pills[] = [App\Models\Event::CATEGORIES[$filters->category], $url(['category' => null]), 'category'];
    }

    if ($filters->setting) {
        $pills[] = [$filters->setting === 'indoor' ? 'Indoors' : 'Outdoors', $url(['setting' => null]), 'setting'];
    }

    if ($filters->level) {
        $levelLabel = $filters->level === 'all' ? 'All levels' : App\Models\Event::LEVELS[$filters->level];
        $pills[] = [$levelLabel, $url(['level' => 'any']), 'level'];
    }
@endphp

<div
    class="grid min-w-0 gap-3"
    x-data="filterSheet"
    @keydown.escape.window="close()"
    @keydown.tab.window="trap($event)"
>
    <form method="GET" action="{{ route($route) }}" class="filter-bar">
        @foreach ($filters->parameters() as $key => $value)
            @continue($key === 'where')
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach
        <label class="filter-search">
            <x-ui.icon name="search" class="h-4 w-4" />
            <input
                name="where"
                type="search"
                value="{{ $filters->where }}"
                placeholder="City or place"
                aria-label="City or place"
                enterkeyhint="search"
                x-on:change="$el.form.requestSubmit()"
            >
        </label>
        <button
            type="button"
            class="filters-trigger motion-press"
            x-ref="trigger"
            @click="show()"
            :aria-expanded="open.toString()"
            aria-haspopup="dialog"
            aria-controls="{{ $sheetId }}"
        >
            <x-ui.icon name="sliders" class="h-4 w-4" />
            Filters
            @if ($count > 0)
                <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-orange px-1.5 text-xs font-semibold text-white" data-filter-count="{{ $count }}">{{ $count }}</span>
            @endif
        </button>
    </form>

    <div
        class="chip-scroller-wrap"
        x-data="{ fade: false }"
        x-init="
            const scroller = $refs.scroller;
            const place = () => {
                const chip = scroller.querySelector('[data-scroll-into-view]');
                if (! chip) return;
                const delta = chip.getBoundingClientRect().left - scroller.getBoundingClientRect().left - 12;
                scroller.scrollLeft += delta;
            };
            const sync = () => {
                fade = scroller.scrollWidth > scroller.clientWidth + 1
                    && scroller.scrollLeft + scroller.clientWidth < scroller.scrollWidth - 2;
            };
            place();
            sync();
            scroller.addEventListener('scroll', sync, { passive: true });
            window.addEventListener('resize', () => { place(); sync(); });
        "
    >
    <div class="chip-scroller" x-ref="scroller">
        <div class="flex flex-none gap-2" role="group" aria-label="Activity">
            <x-ui.chip class="shrink-0" :href="$url(['sport' => null])" :selected="$filters->sport === null">All</x-ui.chip>
            @foreach (App\Models\Event::SPORTS as $value => $label)
                <x-ui.chip
                    class="shrink-0"
                    :href="$filters->sport === $value ? $url(['sport' => null]) : $url(['sport' => $value])"
                    :selected="$filters->sport === $value"
                    :data-scroll-into-view="$filters->sport === $value ? '1' : null"
                >
                    <x-ui.icon :name="App\Models\Event::activityIcon($value)" class="h-4 w-4" />
                    {{ $label }}
                </x-ui.chip>
            @endforeach
        </div>
        <span class="chip-rule" aria-hidden="true"></span>
        <span class="chip-kicker" id="when-{{ $sheetId }}">When</span>
        <div class="flex flex-none gap-2" role="group" aria-labelledby="when-{{ $sheetId }}">
            @foreach (['all' => 'All', 'today' => 'Today', 'weekend' => 'This weekend', 'week' => 'This week'] as $value => $label)
                <x-ui.chip class="shrink-0" :href="$url(['when' => $value])" :selected="$filters->when === $value">{{ $label }}</x-ui.chip>
            @endforeach
        </div>
    </div>
        <span class="chip-fade" x-show="fade" x-cloak aria-hidden="true"></span>
    </div>

    @if ($pills !== [])
        <div class="filter-pills" aria-label="Active filters">
            @foreach ($pills as [$label, $href, $key])
                <a class="filter-pill" href="{{ $href }}" aria-label="Remove {{ $label }}">
                    {{ $label }}
                    <x-ui.icon name="x" class="h-3.5 w-3.5" />
                </a>
            @endforeach
        </div>
    @endif

    <div class="filters-backdrop" x-ref="backdrop" hidden @click="close()"></div>

    <form
        id="{{ $sheetId }}"
        method="GET"
        action="{{ route($route) }}"
        class="filters-sheet"
        hidden
        x-ref="dialog"
        role="dialog"
        aria-modal="true"
        aria-labelledby="{{ $sheetId }}-title"
    >
        @foreach ($filters->parameters() as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach
        <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
            <div>
                <p class="eyebrow dark-eyebrow"><span class="live-dot"></span> NARROW IT DOWN</p>
                <h2 id="{{ $sheetId }}-title" class="font-display text-3xl font-normal uppercase leading-none text-ink">Filters</h2>
            </div>
            <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-control text-ink hover:bg-mist focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink" x-ref="close" @click="close()" aria-label="Close">
                <x-ui.icon name="x" />
            </button>
        </div>
        <div class="filter-sheet-body">
            @include('games.partials.filter-fields')
        </div>
        <div class="filter-sheet-foot">
            <x-ui.button variant="secondary" :href="route($route)">Clear all</x-ui.button>
            <x-ui.button type="submit">{{ $showLabel }}</x-ui.button>
        </div>
    </form>
</div>
