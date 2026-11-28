<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title') · EJAM</title>
        @include('partials.pwa')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas font-sans text-ink antialiased">
        <x-ui.shell>
            <main class="error-split">
                <div class="error-photo" style="background-image: linear-gradient(90deg, rgba(16, 22, 17, 0.55), rgba(16, 22, 17, 0.15)), url('{{ asset('images/marketing/'.trim($__env->yieldContent('photo', 'hero.webp'))) }}')"></div>
                <div class="error-copy">
                    <div class="eyebrow dark-eyebrow"><span class="live-dot"></span> EJAM</div>
                    <h1 class="band-title text-ink">@yield('title')</h1>
                    <p class="mt-3 max-w-md text-base text-ink-muted">@yield('message')</p>
                    <div class="action-row mt-6">
                        <x-ui.button :href="url('/')" block>Back home <x-ui.icon name="arrow-right" class="h-4 w-4" /></x-ui.button>
                    </div>
                </div>
            </main>
        </x-ui.shell>
    </body>
</html>
