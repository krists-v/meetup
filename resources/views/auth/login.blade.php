<x-guest-layout title="Log in" description="Log in, then see what's on.">
    <div class="space-y-1">
        <div class="eyebrow dark-eyebrow"><span class="live-dot"></span> WELCOME BACK</div>
        <h1 class="display-title text-ink">Welcome back</h1>
        <p class="text-base text-ink-muted">Log in, then see what's on.</p>
    </div>

    <x-ui.status class="mt-4" :status="session('status')" />

    <x-ui.google />

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf

        <x-ui.field id="email" name="email" type="email" label="Email" icon="mail" placeholder="you@email.com" hint="The email you signed up with." :value="old('email')" required autofocus autocomplete="username" :messages="$errors->get('email')" />

        <x-ui.field id="password" name="password" type="password" label="Password" icon="lock" placeholder="Your password" hint="The one you chose." required autocomplete="current-password" :messages="$errors->get('password')" />

        <x-ui.checkbox id="remember_me" name="remember">{{ __('Remember me') }}</x-ui.checkbox>

        <x-ui.button type="submit" block>{{ __('Log in') }}</x-ui.button>
    </form>

    <p class="mt-4 flex items-center justify-between gap-3 text-base">
        @if (Route::has('password.request'))
            <a class="font-medium text-ink underline underline-offset-2 hover:text-ink-muted" href="{{ route('password.request') }}">Forgot your password?</a>
        @endif
        <a class="font-medium text-ink underline underline-offset-2 hover:text-ink-muted" href="{{ route('register', request()->only('next')) }}">Create an account</a>
    </p>
</x-guest-layout>
