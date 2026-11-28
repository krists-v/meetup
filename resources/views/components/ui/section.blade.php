@props(['title' => null, 'description' => null])

<section {{ $attributes->merge(['class' => 'space-y-4']) }}>
    @if ($title)
        <div>
            <h2 class="font-display text-3xl font-normal uppercase leading-none tracking-tight text-ink">{{ $title }}</h2>
            @if ($description)
                <p class="mt-2 text-base text-ink-muted">{{ $description }}</p>
            @endif
        </div>
    @endif
    {{ $slot }}
</section>
