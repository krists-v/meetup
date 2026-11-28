@props(['title', 'description' => null, 'illustration' => 'games', 'photo' => false])

@php
    $photos = [
        'games' => 'football.webp',
        'public' => 'volleyball.webp',
        'invites' => 'padel.webp',
        'votes' => 'basketball.webp',
    ];
    $image = $photos[$illustration] ?? 'hero.webp';
@endphp

@if ($photo)
    <div {{ $attributes->merge(['class' => 'empty-panel']) }}>
        <div class="empty-photo" style="background-image: linear-gradient(180deg, rgba(16, 22, 17, 0.05), rgba(16, 22, 17, 0.35)), url('{{ asset('images/marketing/'.$image) }}')"></div>
        <div class="empty-copy">
            <h3 class="font-display text-3xl font-normal uppercase leading-none text-ink">{{ $title }}</h3>
            @if ($description)
                <p class="mt-2 text-base text-ink-muted">{{ $description }}</p>
            @endif
            @isset($action)
                <div class="empty-action mt-4">{{ $action }}</div>
            @endisset
        </div>
    </div>
@else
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
@endif
