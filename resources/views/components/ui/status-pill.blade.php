@props(['event'])

@php
    $label = $event->needsMoreLabel();
    $tone = 'warn';

    if ($label === null && $event->isFull()) {
        $label = 'Full';
    }

    if ($label === null && ! $event->isPoll() && $event->event_date?->isFuture() && $event->event_date->isSameDay(now())) {
        $label = $event->startsInLabel();
        $tone = 'neutral';
    }
@endphp

@if ($label)
    <span data-status-pill class="pointer-events-none absolute right-3 top-3 max-w-[45%] truncate">
        <x-ui.badge :tone="$tone">{{ $label }}</x-ui.badge>
    </span>
@endif
