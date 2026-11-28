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
            <main class="mx-auto w-full max-w-md px-4 py-16">
                <x-ui.card class="space-y-4 text-center">
                    <p class="text-xs font-extrabold tracking-[0.14em] text-orange">EJAM</p>
                    <h1 class="display-title text-ink">@yield('title')</h1>
                    <p class="text-base text-ink-muted">@yield('message')</p>
                    <x-ui.button :href="url('/')" block>Back home</x-ui.button>
                </x-ui.card>
            </main>
        </x-ui.shell>
    </body>
</html>
