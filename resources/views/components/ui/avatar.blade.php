@props(['name', 'user' => null, 'size' => 'list'])

@php
    $initials = collect(preg_split('/\s+/u', trim((string) $name)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    [$box, $width] = match ($size) {
        'chat' => ['h-7 w-7 text-xs', 28],
        'meta' => ['h-8 w-8 text-xs', 32],
        'photo' => ['h-16 w-16 text-lg', 64],
        'profile' => ['profile-avatar-face', 88],
        default => ['h-11 w-11 text-sm', 44],
    };
    $face = $size === 'chat'
        ? "inline-flex {$box} shrink-0 items-center justify-center rounded-full font-semibold text-white"
        : "inline-flex {$box} shrink-0 items-center justify-center rounded-full bg-ink font-semibold text-white";
@endphp

@if ($user?->avatarUrl())
    <img
        src="{{ $user->avatarUrl() }}"
        alt="{{ $name }}"
        width="{{ $width }}"
        height="{{ $width }}"
        {{ $attributes->merge(['class' => "inline-flex {$box} shrink-0 rounded-full bg-mist object-cover"]) }}
    />
@else
<span {{ $attributes->merge(['class' => $face]) }} title="{{ $name }}">
    <span aria-hidden="true">{{ $initials !== '' ? $initials : '?' }}</span>
    <span class="sr-only">{{ $name }}</span>
</span>
@endif
