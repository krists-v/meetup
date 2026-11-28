@props(['href' => '/'])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'wordmark rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2']) }} aria-label="EJAM home">EJAM<span class="wordmark-dot">.</span></a>
