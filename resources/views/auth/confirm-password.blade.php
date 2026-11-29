<x-guest-layout title="Confirm it is you" description="Enter your password to continue." photo="basketball.webp">
    <div class="space-y-1">
        <div class="eyebrow dark-eyebrow"><span class="live-dot"></span> CONFIRM</div>
        <h1 class="display-title text-ink">Confirm it is you</h1>
        <p class="text-base text-ink-muted">Enter your password to continue.</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-6 space-y-4">
        @csrf

        <x-ui.field id="password" name="password" type="password" label="Password" icon="lock" placeholder="Your password" hint="Enter your password to continue." required autocomplete="current-password" :messages="$errors->get('password')" />

        <x-ui.button type="submit" block>{{ __('Continue') }}</x-ui.button>
    </form>
</x-guest-layout>
