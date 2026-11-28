@props(['title' => null, 'description' => null, 'image' => null, 'url' => null, 'plain' => false, 'photo' => 'hero.webp'])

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
                <main class="auth-split">
                    <div class="auth-photo" style="background-image: url('{{ asset('images/marketing/'.$photo) }}')">
                        <div class="auth-photo-copy">
                            <div class="eyebrow"><span class="live-dot"></span> EJAM</div>
                            <h2>Bored?<br><span>Go play.</span></h2>
                        </div>
                    </div>
                    <div class="auth-panel">
                        <div class="auth-card">
                            {{ $slot }}
                        </div>
                    </div>
                </main>
            @endif
        </x-ui.shell>
    </body>
</html>
