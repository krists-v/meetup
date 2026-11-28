<x-guest-layout title="Confirm your email" description="Open the link we sent so we know this address is yours." photo="climbing.webp">
    <div class="space-y-1">
        <div class="eyebrow dark-eyebrow"><span class="live-dot"></span> ONE MORE STEP</div>
        <h1 class="display-title text-ink">Confirm your email</h1>
        <p class="text-base text-ink-muted">We sent a link. Open it so we know this address is yours. If it's missing, we can send another.</p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <p class="mt-4 text-base font-medium text-success">
            A new link is on its way.
        </p>
    @endif

    <div class="mt-6 space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-ui.button type="submit" block>Send it again</x-ui.button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" variant="ghost">{{ __('Log out') }}</x-ui.button>
        </form>
    </div>
</x-guest-layout>
