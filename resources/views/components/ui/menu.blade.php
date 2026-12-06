@props([
    'align' => 'end',
    'label' => null,
    'buttonClass' => 'nav-menu-button',
])

<div
    {{ $attributes->class(['nav-menu', 'is-end' => $align === 'end']) }}
    x-data="{ open: false }"
    @keydown.escape.window="open = false"
    @click.outside="open = false"
>
    <button
        type="button"
        class="{{ $buttonClass }}"
        @click="open = ! open"
        :aria-expanded="open.toString()"
        aria-haspopup="menu"
        @if ($label) aria-label="{{ $label }}" @endif
    >
        {{ $trigger }}
    </button>
    <div
        x-show="open"
        x-cloak
        x-transition.opacity.duration.150ms
        class="nav-menu-panel"
        role="menu"
        @click="if ($event.target.closest('a, button')) open = false"
    >
        {{ $slot }}
    </div>
</div>
