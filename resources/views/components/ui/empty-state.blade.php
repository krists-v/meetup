@props(['title', 'description' => null, 'illustration' => 'games'])

<div {{ $attributes->merge(['class' => 'rounded-card border border-line bg-white px-6 py-10 text-center shadow-card']) }}>
    <x-illustrations.empty :variant="$illustration" class="mx-auto h-28 w-44" />
    <h3 class="mt-4 font-display text-3xl font-normal uppercase leading-none text-ink">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 text-base text-ink-muted">{{ $description }}</p>
    @endif
    @isset($action)
        <div class="mt-4">{{ $action }}</div>
    @endisset
</div>
