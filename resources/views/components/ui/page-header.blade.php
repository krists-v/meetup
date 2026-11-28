@props(['title', 'subtitle' => null])

<div {{ $attributes->merge(['class' => 'flex items-end justify-between gap-3']) }}>
    <div class="min-w-0">
        <h1 class="display-title text-ink">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-3 max-w-xl text-base text-ink-muted">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="shrink-0">{{ $actions }}</div>
    @endisset
</div>
