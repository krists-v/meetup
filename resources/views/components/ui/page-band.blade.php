@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
    'photo' => null,
    'sticker' => null,
    'short' => false,
])

<section {{ $attributes->merge(['class' => 'page-band'.($short ? ' page-band-short' : '')]) }}>
    @if ($photo)
        <div class="page-band-photo" style="background-image: url('{{ asset('images/marketing/'.$photo) }}')"></div>
    @endif
    <div class="page-band-inner">
        @if ($eyebrow)
            <div class="eyebrow"><span class="live-dot"></span> {{ $eyebrow }}</div>
        @endif
        <h1 class="band-title">{{ $title }}</h1>
        @if ($subtitle)
            <p class="band-sub">{{ $subtitle }}</p>
        @endif
        @isset($actions)
            <div class="band-actions">{{ $actions }}</div>
        @endisset
    </div>
    @if ($sticker)
        <div class="page-sticker">{!! nl2br(e(str_replace('|', "\n", $sticker))) !!}</div>
    @endif
</section>
