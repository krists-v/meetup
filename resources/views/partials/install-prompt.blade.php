<div
    class="install-banner"
    data-install-prompt
    x-data="installBanner"
    x-show="open"
    x-cloak
    role="region"
    aria-label="Add to home screen"
>
    <p class="min-w-0 flex-1 text-base text-ink" x-show="mode === 'install'">Add EJAM to your home screen.</p>
    <p class="min-w-0 flex-1 text-base text-ink" x-show="mode === 'ios'">Tap Share, then Add to Home Screen.</p>
    <button type="button" class="install-action" x-show="mode === 'install'" x-on:click="install()">Install</button>
    <button type="button" class="install-dismiss" x-on:click="dismiss()" aria-label="Dismiss">
        <x-ui.icon name="x" class="h-4 w-4" />
    </button>
</div>
