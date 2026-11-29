<div class="game-share">
    <button
        type="button"
        class="share-button"
        data-share-url="{{ $event->shareUrl() }}"
        onclick="var payload = {{ \Illuminate\Support\Js::from(['title' => $event->title, 'text' => $event->shareText(), 'url' => $event->shareUrl()]) }}; if (navigator.share) { navigator.share(payload).catch(function () {}); } else { var menu = this.nextElementSibling; if (menu) { menu.open = true; } }"
    >Share</button>
    <details class="share-fallback">
        <summary>More ways to send</summary>
        <div class="action-stack">
            <x-ui.button variant="secondary" :href="$event->whatsAppUrl()" target="_blank" rel="noopener noreferrer" block>Share on WhatsApp</x-ui.button>
            <x-ui.button
                type="button"
                variant="secondary"
                block
                onclick="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($event->shareUrl()) }}); this.textContent = 'Copied';"
            >Copy link</x-ui.button>
        </div>
    </details>
</div>
