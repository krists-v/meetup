@props(['title' => null, 'description' => null, 'image' => null, 'url' => null, 'plain' => false])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.meta', [
            'title' => $title ?? null,
            'description' => $description ?? null,
            'image' => $image ?? null,
            'url' => $url ?? null,
        ])
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas font-sans text-ink antialiased">
        <x-ui.shell>
            @if ($plain)
                <main class="app-main">
                    {{ $slot }}
                </main>
            @else
                <main class="auth-screen">
                    <div class="auth-wrap">
                        <x-ui.wordmark class="auth-mark" />
                        <div class="auth-card">
                            {{ $slot }}
                        </div>
                    </div>
                </main>
            @endif
        </x-ui.shell>
    </body>
</html>
