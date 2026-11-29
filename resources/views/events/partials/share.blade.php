<section class="game-share" aria-labelledby="share-title">
    <h2 id="share-title" class="font-display text-2xl font-normal uppercase leading-none tracking-tight text-ink">Share this game</h2>
    <div class="share-row">
        <a class="share-icon share-wa" href="{{ $event->whatsAppUrl() }}" target="_blank" rel="noopener noreferrer" aria-label="Share on WhatsApp">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M20.5 3.5A11 11 0 0 0 2.1 17.2L1 23l5.9-1.5A11 11 0 0 0 20.5 3.5M12 20.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3.5.9.9-3.4-.2-.3A8.2 8.2 0 1 1 12 20.2m4.5-6.1c-.2-.1-1.4-.7-1.6-.8s-.4-.1-.5.1-.6.8-.7.9-.3.2-.5.1a6.7 6.7 0 0 1-2-1.2 7.4 7.4 0 0 1-1.4-1.7c-.1-.2 0-.4.1-.5l.4-.4.1-.3a.5.5 0 0 0 0-.4c0-.1-.5-1.3-.7-1.8s-.4-.4-.5-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 11.8 11.8 0 0 0 4.5 4 15 15 0 0 0 1.5.6 3.6 3.6 0 0 0 1.7.1 2.7 2.7 0 0 0 1.8-1.3 2.2 2.2 0 0 0 .2-1.3c-.1-.1-.2-.2-.4-.3"/></svg>
        </a>
        <a class="share-icon share-ms" href="{{ $event->messengerUrl() }}" target="_blank" rel="noopener noreferrer" aria-label="Share on Messenger">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2C6.5 2 2 6.1 2 11.2c0 2.9 1.4 5.5 3.7 7.2V22l3.3-1.8c.9.3 1.9.4 2.9.4 5.5 0 10-4.1 10-9.2S17.5 2 12 2m1 12.4-2.5-2.7-4.9 2.7 5.4-5.7 2.6 2.7 4.8-2.7-5.4 5.7"/></svg>
        </a>
        <a class="share-icon share-tg" href="{{ $event->telegramUrl() }}" target="_blank" rel="noopener noreferrer" aria-label="Share on Telegram">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M21.5 4.4 18.7 19c-.2.9-.8 1.1-1.6.7l-4.4-3.3-2.1 2c-.2.3-.4.5-.9.5l.3-4.6 8.4-7.6c.4-.3-.1-.5-.6-.2L6.5 13.1 2.1 11.7c-.9-.3-.9-.9.2-1.4L20.2 3.2c.8-.3 1.5.2 1.3 1.2"/></svg>
        </a>
        <a class="share-icon share-x" href="{{ $event->xUrl() }}" target="_blank" rel="noopener noreferrer" aria-label="Share on X">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17.6 3h3.1l-6.8 7.8L22 21h-6.2l-4.8-6.3L5.7 21H2.6l7.3-8.3L2 3h6.3l4.4 5.8L17.6 3m-1.1 16.2h1.7L7.6 4.7H5.8l10.7 14.5"/></svg>
        </a>
        <a class="share-icon share-fb" href="{{ $event->facebookUrl() }}" target="_blank" rel="noopener noreferrer" aria-label="Share on Facebook">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M14.5 22v-8.2h2.8l.4-2.8h-3.2V9.2c0-.8.2-1.4 1.4-1.4H18V5.2C17.6 5.1 16.5 5 15.3 5 12.8 5 11 6.5 11 9v2H8.3v2.8H11V22h3.5"/></svg>
        </a>
        <button type="button" class="share-icon share-copy" data-copy-link="{{ $event->shareUrl() }}" aria-label="Copy link">
            <x-ui.icon name="link" class="h-5 w-5" />
            <span class="sr-only">Copy link</span>
            <span class="share-copied" data-copy-label hidden>Copied!</span>
        </button>
        <button
            type="button"
            class="share-icon share-native"
            data-native-share
            hidden
            data-share-title="{{ $event->title }}"
            data-share-text="{{ $event->shareText() }}"
            data-share-url="{{ $event->shareUrl() }}"
            aria-label="Share"
        >
            <x-ui.icon name="share" class="h-5 w-5" />
        </button>
    </div>
</section>
