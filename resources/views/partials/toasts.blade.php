@php
    $quietStatuses = ['profile-updated', 'password-updated', 'verification-link-sent'];
    $status = session('status');
    $items = [];

    if (auth()->check()) {
        $unread = auth()->user()->unreadNotifications;
        $eventIds = $unread
            ->map(fn ($notice) => $notice->data['event_id'] ?? null)
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
        $existingIds = $eventIds->isEmpty()
            ? collect()
            : \App\Models\Event::query()->whereIn('id', $eventIds)->pluck('id')->map(fn ($id) => (int) $id);

        foreach ($unread as $notice) {
            $message = $notice->data['message'] ?? null;

            if (! is_string($message) || $message === '') {
                continue;
            }

            $eventId = $notice->data['event_id'] ?? null;

            if (is_numeric($eventId) && ! $existingIds->contains((int) $eventId)) {
                $notice->markAsRead();

                continue;
            }

            $items[] = [
                'id' => $notice->id,
                'message' => $message,
                'href' => is_numeric($eventId) ? route('events.show', (int) $eventId) : null,
                'icon' => 'bell',
                'auto' => false,
                'action' => route('notifications.read', $notice),
            ];
        }
    }

    if (is_string($status) && $status !== '' && ! in_array($status, $quietStatuses, true)) {
        array_unshift($items, [
            'id' => null,
            'message' => $status,
            'href' => null,
            'icon' => 'check',
            'auto' => true,
            'action' => route('notices.dismiss'),
        ]);
    }

    $more = max(0, count($items) - 3);
@endphp

@if ($items !== [])
    <div class="toast-stack" x-data="noticeStack({{ $more }})">
        @foreach ($items as $index => $item)
            <div class="toast-item {{ $index >= 3 ? 'is-extra' : '' }}" @if ($item['auto']) data-auto-dismiss @endif>
                <div class="toast-clip">
                    <div class="toast-card" role="status">
                        @if ($item['id'] === null && is_array(session('earned_awards')) && session('earned_awards') !== [])
                            <span class="toast-awards">
                                @foreach (session('earned_awards') as $award)
                                    <x-ui.award :badge="$award" mini fresh />
                                @endforeach
                            </span>
                        @else
                            <span class="toast-icon" aria-hidden="true"><x-ui.icon :name="$item['icon']" class="h-5 w-5" /></span>
                        @endif
                        <p>
                            {{ $item['message'] }}
                            @if ($item['href'])
                                <a class="toast-link" href="{{ $item['href'] }}">See the game</a>
                            @endif
                        </p>
                        <form class="toast-close" method="POST" action="{{ $item['action'] }}" x-on:submit.prevent="dismiss($event)">
                            @csrf
                            <button type="submit" aria-label="Dismiss">
                                <span class="toast-mark" data-toast-icon><x-ui.icon name="x" class="h-4 w-4" /></span>
                                <span class="toast-mark toast-spin motion-spin" data-toast-spin hidden></span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
        @if ($more > 0)
            <p class="toast-more" x-show="more > 0" x-cloak x-text="'+' + more + ' more'">+{{ $more }} more</p>
        @endif
    </div>
@endif
