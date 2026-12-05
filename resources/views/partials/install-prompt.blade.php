<div
    class="install-card"
    data-install-prompt
    data-celebrate="{{ session('install_offer') ? '1' : '0' }}"
    x-data="installBanner"
    x-show="open"
    x-cloak
    x-transition:enter="install-motion"
    x-transition:enter-start="install-start"
    x-transition:enter-end="install-end"
    x-transition:leave="install-motion"
    x-transition:leave-start="install-end"
    x-transition:leave-end="install-start"
    role="region"
    aria-label="Get the EJAM app"
>
    <img class="install-mark" src="{{ asset('icons/icon-192.png') }}" width="48" height="48" alt="">

    <div class="install-copy">
        <h2 class="install-title" x-show="celebrate">You're in! Get the app so you don't miss reminders.</h2>
        <h2 class="install-title" x-show="! celebrate && kind === 'ios' && iphone">Add EJAM to your iPhone</h2>
        <h2 class="install-title" x-show="! celebrate && kind === 'ios' && ! iphone">Add EJAM to your iPad</h2>
        <h2 class="install-title" x-show="! celebrate && kind !== 'ios'">Get the EJAM app</h2>

        <div class="install-lines" x-show="kind !== 'ios'">
            <p class="install-line install-line-long">Open games in one tap. Works like an app, no App Store needed.</p>
            <p class="install-line install-line-short">Open games in one tap.</p>
        </div>

        <p class="install-steps" x-show="kind === 'ios'">
            Tap
            <span class="install-step"><x-ui.icon name="share-up" class="h-4 w-4" /> Share</span>,
            then
            <span class="install-step"><x-ui.icon name="plus-square" class="h-4 w-4" /> Add to Home Screen</span>
        </p>
    </div>

    <button type="button" class="install-go" x-show="canInstall" x-on:click="install()">
        <x-ui.icon name="download" class="h-4 w-4" />
        Install
    </button>

    <button type="button" class="install-x" x-on:click="dismiss()" aria-label="Close">
        <x-ui.icon name="x" class="h-4 w-4" />
    </button>

    <span class="install-nudge" x-show="kind === 'ios' && iphone" aria-hidden="true">
        <x-ui.icon name="chevron-down" class="h-6 w-6" />
    </span>
</div>
