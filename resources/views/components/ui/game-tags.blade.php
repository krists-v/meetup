@props(['event', 'needs' => false])

@php
    $tags = [];

    if ($event->seekingPlayer()) {
        $tags[] = ['label' => 'Need a player', 'tone' => 'warn'];
    }

    if ($needs && ($more = $event->needsMoreLabel())) {
        $tags[] = ['label' => $more, 'tone' => 'warn'];
    }

    if ($event->come_solo) {
        $tags[] = ['label' => 'Come solo', 'tone' => 'neutral'];
    }

    if ($event->visibility === 'private') {
        $tags[] = ['label' => 'Private', 'tone' => 'neutral'];
    }

    $visible = array_slice($tags, 0, 2);
    $extra = count($tags) - count($visible);
@endphp

@if ($visible !== [])
    <div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }} data-game-tags>
        @foreach ($visible as $tag)
            <x-ui.badge :tone="$tag['tone']">{{ $tag['label'] }}</x-ui.badge>
        @endforeach
        @if ($extra > 0)
            <span class="text-sm font-medium text-ink-muted">+{{ $extra }}</span>
        @endif
    </div>
@endif
