@props(['badge', 'mini' => false])

@php
    $model = $badge instanceof \App\Models\UserBadge;
    $label = $model ? $badge->label() : (string) ($badge['name'] ?? '');
    $tier = $model ? $badge->tier() : (string) ($badge['tier'] ?? 'bronze');
    $icon = $model ? $badge->icon() : (string) ($badge['icon'] ?? 'star');
    $earned = $model ? true : (bool) ($badge['earned'] ?? false);
    $current = $model ? null : ($badge['current'] ?? null);
    $goal = $model ? null : ($badge['goal'] ?? null);
@endphp

<span @class(['award', 'is-mini' => $mini, 'is-locked' => ! $earned]) title="{{ $label }}">
    <span @class(['award-tile', 'is-'.$tier])>
        @switch($icon)
            @case('play')
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 6.5v11l10-5.5-10-5.5z"/></svg>
                @break
            @case('hash')
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M9 4 7 20M17 4l-2 16M5 9h15M4 15h15"/></svg>
                @break
            @case('home')
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M4 11.5 12 5l8 6.5V20a1 1 0 0 1-1 1h-5v-6H10v6H5a1 1 0 0 1-1-1v-8.5z"/></svg>
                @break
            @case('sun')
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="3.5"/><path d="M12 3.5V6M12 18v2.5M4.8 4.8l1.8 1.8M17.4 17.4l1.8 1.8M3.5 12H6M18 12h2.5M4.8 19.2l1.8-1.8M17.4 6.6l1.8-1.8"/></svg>
                @break
            @case('layers')
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m12 4 8 4-8 4-8-4 8-4zM4 12l8 4 8-4M4 16l8 4 8-4"/></svg>
                @break
            @case('check')
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12.5 10 17l9-10"/></svg>
                @break
            @default
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3.5 14.2 9l5.8.4-4.5 3.8 1.4 5.6L12 15.8 7.1 18.8 8.5 13.2 4 9.4 9.8 9 12 3.5z"/></svg>
        @endswitch
    </span>
    @if ($mini)
        <span class="sr-only">{{ $label }}</span>
    @else
        <span class="award-name">{{ $label }}</span>
        @if (! $earned && $goal)
            <span class="award-progress">{{ $current }}/{{ $goal }}</span>
        @endif
    @endif
</span>
