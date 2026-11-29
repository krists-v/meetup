<x-guest-layout title="Create an account" description="An account takes a minute. Then say you're in, or start a game." photo="reassurance.webp">
    <div class="space-y-1">
        <div class="eyebrow dark-eyebrow"><span class="live-dot"></span> NEW HERE</div>
        <h1 class="display-title text-ink">Come play</h1>
        <p class="text-base text-ink-muted">An account takes a minute. Then say you're in, or start a game.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf

        <x-ui.field id="name" name="name" label="Name" icon="user" placeholder="Alex" hint="This is the name people see when you show up." :value="old('name')" required autofocus autocomplete="name" :messages="$errors->get('name')" />

        <x-ui.field id="email" name="email" type="email" label="Email" icon="mail" placeholder="you@email.com" hint="We'll use this to send the link." :value="old('email')" required autocomplete="username" :messages="$errors->get('email')" />

        <x-ui.field id="password" name="password" type="password" label="Password" icon="lock" placeholder="A long one" hint="Make it long, and don't reuse it." required autocomplete="new-password" :messages="$errors->get('password')" />

        <x-ui.field id="password_confirmation" name="password_confirmation" type="password" label="Confirm password" placeholder="Same one again" hint="Type it once more." required autocomplete="new-password" :messages="$errors->get('password_confirmation')" />

        <p class="text-base text-ink-muted">
            By creating an account you agree to the
            <a class="font-medium text-ink underline underline-offset-2 hover:text-ink-muted" href="{{ route('terms') }}">terms</a>
            and the
            <a class="font-medium text-ink underline underline-offset-2 hover:text-ink-muted" href="{{ route('privacy') }}">privacy policy</a>.
        </p>

        <x-ui.button type="submit" block>Create an account</x-ui.button>
    </form>

    <p class="mt-4 text-base text-ink-muted">
        Already playing?
        <a class="font-medium text-ink underline underline-offset-2 hover:text-ink-muted" href="{{ route('login') }}">Log in</a>
    </p>
</x-guest-layout>
