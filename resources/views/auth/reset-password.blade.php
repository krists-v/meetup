<x-guest-layout title="Choose a new password" description="Make it long, and don't reuse it." photo="football.webp">
    <div class="space-y-1">
        <div class="eyebrow dark-eyebrow"><span class="live-dot"></span> PASSWORD</div>
        <h1 class="display-title text-ink">Choose a new password</h1>
        <p class="text-base text-ink-muted">Make it long, and don't reuse it.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="mt-6 space-y-4">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-ui.field id="email" name="email" type="email" label="Email" icon="mail" placeholder="you@email.com" :value="old('email', $request->email)" required autofocus autocomplete="username" :messages="$errors->get('email')" />

        <x-ui.field id="password" name="password" type="password" label="Password" icon="lock" placeholder="A long one" hint="Make it long, and don't reuse it." required autocomplete="new-password" :messages="$errors->get('password')" />

        <x-ui.field id="password_confirmation" name="password_confirmation" type="password" label="Confirm password" placeholder="Same one again" required autocomplete="new-password" :messages="$errors->get('password_confirmation')" />

        <x-ui.button type="submit" block>Save</x-ui.button>
    </form>

    <p class="mt-4 text-base">
        <a class="font-medium text-ink underline underline-offset-2 hover:text-ink-muted" href="{{ route('login') }}">Back to log in</a>
    </p>
</x-guest-layout>
