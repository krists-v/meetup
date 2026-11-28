@props(['event'])

@php
    $label = $event->needsMoreLabel();
    $full = false;

    if ($label === null && $event->isFull()) {
        $label = 'Full';
        $full = true;
    }

    if ($label === null && ! $event->isPoll() && $event->event_date?->isFuture() && $event->event_date->isSameDay(now())) {
        $label = $event->startsInLabel();
    }
@endphp

@if ($label)
    <span data-status-pill @class(['spots-pill', 'spots-full' => $full])>{{ $label }}</span>
@endif
