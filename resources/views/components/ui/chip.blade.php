@props([
    'sport' => null,
    'label' => null,
    'href' => null,
    'selected' => false,
    'for' => null,
])

@php
    $text = $label;

    if ($text === null && $sport !== null) {
        $key = array_key_exists((string) $sport, \App\Models\Event::SPORTS) ? (string) $sport : 'other';
        $text = \App\Models\Event::SPORTS[$key];
    }

    $base = 'relative z-10 choice-pill'.($selected ? ' is-selected' : '');
@endphp

@if ($for)
    <label for="{{ $for }}" {{ $attributes->merge(['class' => $base]) }}>
        {{ $slot->isEmpty() ? $text : $slot }}
    </label>
@elseif ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $base]) }}>
        {{ $slot->isEmpty() ? $text : $slot }}
    </a>
@else
    <span {{ $attributes->merge(['class' => $base]) }}>
        {{ $slot->isEmpty() ? $text : $slot }}
    </span>
@endif
