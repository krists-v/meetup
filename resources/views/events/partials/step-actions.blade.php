<div class="step-actions">
    <div class="step-buttons">
        <div x-show="step > 1" @if ($startStep === 1) x-cloak @endif>
            <x-ui.button type="button" variant="secondary" x-on:click="back()">Back</x-ui.button>
        </div>
        <div x-show="step < 4">
            <x-ui.button type="button" x-on:click="next()">Next</x-ui.button>
        </div>
        <div x-show="step === 4" @if ($startStep !== 4) x-cloak @endif>
            <x-ui.button type="submit">{{ $submit }}</x-ui.button>
        </div>
    </div>
    <a class="step-cancel" href="{{ $editing ? route('events.show', $event) : route('dashboard') }}">Cancel</a>
</div>
