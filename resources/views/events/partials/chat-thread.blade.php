@php
    $viewer = auth()->user();
    $visible = $event->comments->reject(function ($comment) use ($viewer) {
        return $comment->user !== null && $viewer !== null && $viewer->hasBlocked($comment->user);
    })->values();

    $tz = config('app.timezone');
    $rows = [];
    $previousUser = null;
    $previousDay = null;
    $nameColors = ['chat-name-1', 'chat-name-2', 'chat-name-3', 'chat-name-4', 'chat-name-5'];

    foreach ($visible as $comment) {
        $at = $comment->created_at->copy()->timezone($tz);
        $day = $at->toDateString();

        if ($day !== $previousDay) {
            $rows[] = [
                'kind' => 'day',
                'label' => $at->isToday() ? 'Today' : ($at->isYesterday() ? 'Yesterday' : $at->isoFormat('D MMM')),
            ];
            $previousUser = null;
        }

        $rows[] = [
            'kind' => 'message',
            'comment' => $comment,
            'mine' => $viewer !== null && $comment->user_id === $viewer->id,
            'first' => $previousUser !== $comment->user_id,
            'time' => $at->format('H:i'),
            'nameClass' => $event->isCreator($comment->user) ? 'chat-name-host' : $nameColors[$comment->user_id % 5],
        ];

        $previousUser = $comment->user_id;
        $previousDay = $day;
    }

    foreach ($rows as $index => $row) {
        if ($row['kind'] !== 'message') {
            continue;
        }

        $next = $rows[$index + 1] ?? null;
        $rows[$index]['tail'] = ! ($next && $next['kind'] === 'message' && $next['first'] === false);
    }
@endphp

@if ($visible->isEmpty())
    <p class="chat-empty">Nothing in the chat yet. Say if you're bringing a ball.</p>
@else
    <div class="chat-log">
        @foreach ($rows as $row)
            @if ($row['kind'] === 'day')
                <p class="chat-day">{{ $row['label'] }}</p>
            @else
                @php $comment = $row['comment']; @endphp
                <div @class(['chat-row', 'chat-mine' => $row['mine'], 'chat-first' => $row['first']])>
                    @unless ($row['mine'])
                        <div class="chat-avatar">
                            @if ($row['first'])
                                <x-ui.avatar :name="$comment->user->name" :user="$comment->user" size="meta" />
                            @endif
                        </div>
                    @endunless
                    <div @class(['chat-bubble', 'chat-tail' => $row['tail']])>
                        @if ($row['first'] && ! $row['mine'])
                            <p class="chat-who">
                                <a href="{{ route('players.show', $comment->user) }}" @class(['chat-name', $row['nameClass']])>{{ $comment->user->name }}</a>
                                @if ($event->isCreator($comment->user))
                                    <span class="chat-host">Host</span>
                                @endif
                            </p>
                        @endif
                        <p class="chat-body">{{ $comment->body }}</p>
                        <time class="chat-time" datetime="{{ $comment->created_at->toIso8601String() }}">{{ $row['time'] }}</time>
                        @if ($viewer)
                            <details class="chat-menu">
                                <summary aria-label="Message actions"><x-ui.icon name="more-horizontal" class="h-4 w-4" /></summary>
                                <div class="chat-menu-panel">
                                    @if ($viewer->id === $comment->user_id || $event->isCreator($viewer))
                                        <form method="POST" action="{{ route('events.comments.destroy', [$event, $comment]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="chat-remove">Remove</button>
                                        </form>
                                    @endif
                                    @if ($viewer->id !== $comment->user_id)
                                        @include('players.partials.actions', ['player' => $comment->user, 'prefix' => 'chat-'.$comment->id])
                                    @endif
                                </div>
                            </details>
                        @endif
                    </div>
                </div>
            @endif
        @endforeach
    </div>
@endif
