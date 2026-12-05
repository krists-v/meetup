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
        <script>
            (function () {
                function quiet(transition) {
                    if (!transition) {
                        return;
                    }

                    if (transition.ready && transition.ready.catch) {
                        transition.ready.catch(function () {});
                    }

                    if (transition.updateCallbackDone && transition.updateCallbackDone.catch) {
                        transition.updateCallbackDone.catch(function () {});
                    }

                    if (transition.finished && transition.finished.catch) {
                        transition.finished.catch(function () {});
                    }
                }

                window.addEventListener('pagereveal', function (event) {
                    quiet(event.viewTransition);

                    if (event.viewTransition && location.pathname === '/venues') {
                        event.viewTransition.skipTransition();
                    }
                });

                window.addEventListener('pageswap', function (event) {
                    quiet(event.viewTransition);
                });

                if (typeof document.startViewTransition === 'function') {
                    var native = document.startViewTransition.bind(document);

                    document.startViewTransition = function (callback) {
                        if (location.pathname === '/venues') {
                            if (typeof callback === 'function') {
                                callback();
                            }

                            return {
                                finished: Promise.resolve(),
                                ready: Promise.resolve(),
                                updateCallbackDone: Promise.resolve(),
                                skipTransition: function () {},
                            };
                        }

                        var transition = native(callback);
                        quiet(transition);

                        return transition;
                    };
                }
            })();
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @if (request()->routeIs('venues.index'))
            <style>@view-transition { navigation: none; }</style>
        @endif
    </head>
    <body class="bg-canvas font-sans text-ink antialiased">
        <x-ui.shell>
            @include('partials.toasts')
            <main class="app-main">
                {{ $slot }}
            </main>
        </x-ui.shell>
    </body>
</html>
