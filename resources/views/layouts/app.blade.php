<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.meta', [
            'title' => $title ?? null,
            'description' => $description ?? null,
            'image' => $image ?? null,
            'url' => $url ?? null,
        ])
        <script>document.documentElement.classList.add('js');</script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas font-sans text-ink antialiased">
        <x-ui.shell>
            <main class="mx-auto w-full max-w-[1160px] px-4 py-8 sm:px-8">
                @php
                    $status = session('status');
                    $quietStatuses = ['profile-updated', 'password-updated', 'verification-link-sent'];
                @endphp
                @if (is_string($status) && $status !== '' && ! in_array($status, $quietStatuses, true))
                    <p class="mb-4 rounded-card bg-success-soft px-4 py-3 text-base text-success" role="status">{{ $status }}</p>
                @endif
                @auth
                    @foreach (auth()->user()->unreadNotifications as $notice)
                        @if (is_string($notice->data['message'] ?? null))
                            <p class="mb-4 rounded-card bg-success-soft px-4 py-3 text-base text-success" role="status">
                                {{ $notice->data['message'] }}
                                @if (! empty($notice->data['event_id']))
                                    <a href="{{ route('events.show', $notice->data['event_id']) }}" class="font-medium underline">See the game</a>
                                @endif
                            </p>
                        @endif
                    @endforeach
                @endauth
                {{ $slot }}
            </main>
        </x-ui.shell>
    </body>
</html>
