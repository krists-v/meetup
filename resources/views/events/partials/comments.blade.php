@php
    $canWrite = auth()->user()?->can('create', [\App\Models\Comment::class, $event]) ?? false;
    $dockOnSticky = ($rsvpSettled ?? false) && ! $event->isPoll();
    $replies = ['On my way', 'Running 5 min late', "Who's bringing a ball?"];
@endphp

<section class="game-chat" aria-labelledby="chat-title" x-data="gameChat(@js(route('events.comments.index', $event)))">
    <h2 id="chat-title" class="font-display text-3xl font-normal uppercase leading-none tracking-tight text-ink">Chat</h2>
    <div class="chat-card">
        <div class="chat-thread" x-ref="thread">
            @include('events.partials.chat-thread')
        </div>

        @if ($canWrite)
            <form method="POST" action="{{ route('events.comments.store', $event) }}" class="chat-dock">
                @csrf
                <div class="chat-chips">
                    @foreach ($replies as $reply)
                        <button type="submit" name="body" value="{{ $reply }}" class="chat-chip">{{ $reply }}</button>
                    @endforeach
                </div>
                <x-ui.error :messages="$errors->get('body')" />
                <div @class(['chat-compose', 'chat-dock-mobile-off' => $dockOnSticky]) x-data="{ n: {{ mb_strlen((string) old('body', '')) }} }">
                    <label class="sr-only" for="comment-body">Message</label>
                    <input id="comment-body" name="body" type="text" maxlength="1000" value="{{ old('body') }}" placeholder="Message" class="chat-input" x-on:input="n = Array.from($event.target.value).length">
                    <span class="chat-count" x-text="n + '/1000'">{{ mb_strlen((string) old('body', '')) }}/1000</span>
                    <button type="submit" class="chat-send" aria-label="Send">
                        <x-ui.icon name="send" class="h-5 w-5" />
                    </button>
                </div>
            </form>
        @else
            <p class="chat-lock">Join the game to say something.</p>
        @endif
    </div>
    <template x-teleport="body">
        <div x-show="menuOpen" x-cloak @keydown.escape.window="closeMenu()">
            <div class="chat-popover-backdrop" @click="closeMenu()"></div>
            <div
                class="chat-popover"
                :class="{ 'is-sheet': sheet }"
                :style="sheet ? '' : `top:${menuTop}px;left:${menuLeft}px`"
                x-html="menuHtml"
                @click.stop
            ></div>
        </div>
    </template>
</section>
