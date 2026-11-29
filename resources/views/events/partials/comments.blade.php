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
                <input type="hidden" name="parent_id" value="{{ old('parent_id') }}">
                <div class="chat-chips">
                    @foreach ($replies as $reply)
                        <button type="submit" name="body" value="{{ $reply }}" class="chat-chip">{{ $reply }}</button>
                    @endforeach
                </div>
                <x-ui.error :messages="$errors->get('body')" />
                <x-ui.error :messages="$errors->get('parent_id')" />
                <div @class(['chat-compose', 'chat-dock-mobile-off' => $dockOnSticky])>
                    <label class="sr-only" for="comment-body">Message</label>
                    <input id="comment-body" name="body" type="text" maxlength="1000" value="{{ old('body') }}" placeholder="Say something" class="chat-input">
                    <button type="submit" class="chat-send">Send</button>
                </div>
            </form>
        @else
            <p class="chat-lock">Join the game to say something.</p>
        @endif
    </div>
</section>
