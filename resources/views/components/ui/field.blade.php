@props([
    'label',
    'name' => null,
    'id' => null,
    'type' => 'text',
    'icon' => null,
    'hint' => null,
    'messages' => [],
    'max' => null,
    'value' => null,
    'placeholder' => null,
    'bare' => false,
])

@php
    $id = $id ?: $name;
    $messages = array_values(array_filter((array) $messages, fn ($message) => filled($message)));
    $invalid = $messages !== [];
    $text = $value === null || $type === 'password' ? '' : (string) $value;
    $hintId = $id.'-hint';
    $errorId = $id.'-error';
    $described = collect([
        filled($hint) ? $hintId : null,
        $invalid ? $errorId : null,
    ])->filter()->implode(' ');
    $placeholder = $placeholder ?: ' ';
    $required = $attributes->has('required');
    $control = [
        'id' => $id,
        'class' => 'field-input',
        'placeholder' => $placeholder,
    ];

    if ($name) {
        $control['name'] = $name;
    }

    if ($max) {
        $control['maxlength'] = $max;
    }

    if ($invalid) {
        $control['aria-invalid'] = 'true';
    }

    if ($described !== '') {
        $control['aria-describedby'] = $described;
    }
@endphp

<div
    @class([
        'field',
        'has-icon' => filled($icon),
        'is-password' => $type === 'password',
        'is-area' => $type === 'textarea',
        'is-invalid' => $invalid,
        'is-bare' => $bare,
        'is-filled' => $type === 'select' || ($text !== '' && $type !== 'password'),
    ])
    @if ($required) data-need @endif
    x-data="{ filled: @js($text !== ''), count: @js(mb_strlen($text)), show: false, blurred: false }"
    x-on:input="filled = $event.target.value !== ''; count = Array.from($event.target.value).length"
    x-on:focusout="if ($event.target.classList.contains('field-input') && (! $event.relatedTarget || ! $el.contains($event.relatedTarget))) blurred = true"
    x-on:field-attempt="blurred = true"
>
    @if ($icon)
        <span class="field-icon" aria-hidden="true"><x-ui.icon :name="$icon" class="h-5 w-5" /></span>
    @endif

    @if ($type === 'textarea')
        <textarea {{ $attributes->merge($control) }}>{{ $value }}</textarea>
    @elseif ($type === 'select')
        <select {{ $attributes->merge($control) }}>{{ $slot }}</select>
    @elseif ($type === 'password')
        <input type="password" x-bind:type="show ? 'text' : 'password'" value="" {{ $attributes->merge($control) }}>
    @else
        <input type="{{ $type }}" value="{{ $text }}" {{ $attributes->merge($control) }}>
    @endif

    @unless ($bare)
        <label class="field-label" for="{{ $id }}">{{ $label }}</label>
    @endunless

    @if ($type === 'password')
        <button type="button" class="field-toggle" x-on:click="show = ! show" x-bind:aria-label="show ? 'Hide password' : 'Show password'">
            <x-ui.icon name="eye" class="h-5 w-5" x-show="! show" />
            <x-ui.icon name="eye-off" class="h-5 w-5" x-show="show" x-cloak />
        </button>
    @endif

    @if (filled($hint) || $max || $required)
        <div class="field-meta">
            <div>
                @if (filled($hint))
                    <p id="{{ $hintId }}" class="field-hint">{{ $hint }}</p>
                @endif
                @if ($required)
                    <template x-if="blurred && ! filled">
                        <p class="field-hint is-warn">Add this, then carry on.</p>
                    </template>
                @endif
            </div>
            @if ($max)
                <span class="field-count"><span x-text="count">{{ mb_strlen($text) }}</span>/{{ $max }}</span>
            @endif
        </div>
    @endif

    @if ($invalid)
        <ul id="{{ $errorId }}" class="field-error">
            @foreach ($messages as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif
</div>
