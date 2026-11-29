@php
    $viewer = auth()->user();
    $canWrite = $viewer !== null && $viewer->can('create', [\App\Models\Comment::class, $event]);
    $visible = $event->comments->reject(function ($comment) use ($viewer) {
        return $comment->user !== null && $viewer !== null && $viewer->hasBlocked($comment->user);
    })->values();

    $groups = [];

    foreach ($visible as $comment) {
        $last = array_key_last($groups);

        if ($last !== null && $groups[$last]['user_id'] === $comment->user_id) {
            $groups[$last]['comments']->push($comment);
        } else {
            $groups[] = [
                'user_id' => $comment->user_id,
                'mine' => $viewer !== null && $comment->user_id === $viewer->id,
                'comments' => collect([$comment]),
            ];
        }
    }
@endphp

@if ($visible->isEmpty())
    <p class="chat-empty">Nothing in the chat yet. Say if you're bringing a ball.</p>
@else
    <ol class="chat-log">
        @foreach ($groups as $group)
            <li @class(['chat-group', 'chat-mine' => $group['mine']])>
                @php $head = $group['comments']->first(); @endphp
                <div class="chat-who">
                    <x-ui.avatar :name="$head->user->name" :user="$head->user" size="meta" />
                    <a href="{{ route('players.show', $head->user) }}" class="chat-name">{{ $head->user->name }}</a>
                    @if ($event->isCreator($head->user))
                        <span class="chat-host">Host</span>
                    @endif
                </div>
                @foreach ($group['comments'] as $comment)
                    <div class="chat-bubble">
                        @if ($comment->parent)
                            <p class="chat-quote">
                                @if ($comment->parent->user && $viewer && $viewer->hasBlocked($comment->parent->user))
                                    Hidden message
                                @else
                                    {{ \Illuminate\Support\Str::limit($comment->parent->body, 80) }}
                                @endif
                            </p>
                        @endif
                        <p class="chat-body">{{ $comment->body }}</p>
                        <p class="chat-time">{{ $comment->created_at->diffForHumans() }}</p>
                        <div class="chat-reacts">
                            @foreach (\App\Models\CommentReaction::EMOJIS as $key => $glyph)
                                @php
                                    $count = $comment->reactions->where('emoji', $key)->count();
                                    $on = $viewer && $comment->reactions->contains(fn ($reaction) => $reaction->emoji === $key && $reaction->user_id === $viewer->id);
                                @endphp
                                @if ($canWrite)
                                    <form method="POST" action="{{ route('events.comments.react', [$event, $comment]) }}">
                                        @csrf
                                        <button type="submit" name="emoji" value="{{ $key }}" @class(['chat-react', 'is-on' => $on])>{{ $glyph }}@if ($count > 0) {{ $count }}@endif</button>
                                    </form>
                                @elseif ($count > 0)
                                    <span class="chat-react">{{ $glyph }} {{ $count }}</span>
                                @endif
                            @endforeach
                        </div>
                        @if ($canWrite && $comment->parent_id === null)
                            <details class="chat-reply">
                                <summary>Reply</summary>
                                <form method="POST" action="{{ route('events.comments.store', $event) }}" class="chat-compose">
                                    @csrf
                                    <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                                    <label class="sr-only" for="reply-{{ $comment->id }}">Reply</label>
                                    <input id="reply-{{ $comment->id }}" name="body" type="text" maxlength="1000" placeholder="Reply" class="chat-input">
                                    <button type="submit" class="chat-send">Send</button>
                                </form>
                            </details>
                        @endif
                        @if ($viewer && ($viewer->id === $comment->user_id || $event->isCreator($viewer)))
                            <details class="chat-menu">
                                <summary aria-label="Message actions"><x-ui.icon name="more-horizontal" class="h-4 w-4" /></summary>
                                <form method="POST" action="{{ route('events.comments.destroy', [$event, $comment]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="chat-remove">Remove</button>
                                </form>
                                @if ($viewer->id !== $comment->user_id)
                                    @include('players.partials.actions', ['player' => $comment->user, 'prefix' => 'chat-'.$comment->id])
                                @endif
                            </details>
                        @endif
                    </div>
                @endforeach
            </li>
        @endforeach
    </ol>
@endif
