@props(['badge', 'mini' => false, 'quiet' => false, 'fresh' => false])

{{-- Badge pictures are Microsoft Fluent 3D emoji (MIT), self-hosted as webp. --}}
@php
    $model = $badge instanceof \App\Models\UserBadge;
    $label = $model ? $badge->label() : (string) ($badge['name'] ?? '');
    $tier = $model ? $badge->tier() : (string) ($badge['tier'] ?? 'bronze');
    $icon = $model ? $badge->icon() : (string) ($badge['icon'] ?? 'spark-ball');
    $earned = $model ? true : (bool) ($badge['earned'] ?? false);
    $current = $model ? null : ($badge['current'] ?? null);
    $goal = $model ? null : ($badge['goal'] ?? null);

    $art = [
        'spark-ball' => ['running-shoe.webp'],
        'streak-10' => ['fire.webp', '10'],
        'streak-25' => ['fire.webp', '25'],
        'streak-50' => ['fire.webp', '50'],
        'flag-5' => ['megaphone.webp', '5'],
        'flag-10' => ['megaphone.webp', '10'],
        'sunrise' => ['sunrise.webp'],
        'balls' => ['soccer.webp', 'basketball.webp'],
        'shield-check' => ['check.webp'],
        'trophy' => ['trophy.webp'],
    ];
    $piece = $art[$icon] ?? $art['spark-ball'];
    $images = array_values(array_filter($piece, fn ($part) => str_ends_with((string) $part, '.webp')));
    $number = collect($piece)->first(fn ($part) => is_string($part) && ! str_ends_with($part, '.webp'));
@endphp

<span
    @class([
        'award',
        'is-mini' => $mini,
        'is-locked' => ! $earned,
        'is-new' => $fresh && $earned,
        'is-live' => $earned && $tier === 'champion',
    ])
    title="{{ $label }}"
>
    <span class="award-spin">
        <span @class(['award-tile', 'is-'.$tier]) data-award-icon="{{ $icon }}">
            @foreach ($images as $image)
                <img
                    class="{{ $loop->first ? 'award-art' : 'award-art award-art-b' }}"
                    src="{{ asset('images/badges/'.$image) }}"
                    alt=""
                    width="128"
                    height="128"
                    decoding="async"
                >
            @endforeach
            @if (is_string($number))
                <span class="award-pill">{{ $number }}</span>
            @endif
        </span>
    </span>
    @if ($mini || $quiet)
        <span class="sr-only">{{ $label }}</span>
    @else
        <span class="award-name">{{ $label }}</span>
        @if (! $earned && $goal)
            <span class="award-progress">{{ $current }}/{{ $goal }}</span>
        @endif
    @endif
</span>
