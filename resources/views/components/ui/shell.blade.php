<div @class([
    'min-h-screen bg-canvas text-ink',
    'has-tab-bar pb-16 sm:pb-0' => auth()->check() && ! request()->routeIs('venues.index'),
    'has-tab-bar' => auth()->check() && request()->routeIs('venues.index'),
])>
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-white focus:px-3 focus:py-2">Skip to content</a>

    <x-ui.header />

    <div id="main">
        {{ $slot }}
    </div>

    @unless (request()->routeIs('venues.index'))
        <x-ui.footer />
    @endunless

    @unless (request()->routeIs(['login', 'register', 'password.*', 'verification.*']))
        @include('partials.install-prompt')
    @endunless

    @auth
        <nav class="app-tabbar fixed inset-x-0 bottom-0 z-30 border-t border-line bg-canvas sm:hidden" style="padding-bottom: env(safe-area-inset-bottom)" aria-label="Mobile">
            <div class="relative grid grid-cols-4" x-data="motionIndicator" data-indicator="mobile-nav" data-indicator-mode="bar">
                <span class="motion-slide pointer-events-none absolute top-0 h-0.5 rounded-full bg-orange" x-ref="indicator" hidden aria-hidden="true"></span>
                <a href="{{ route('dashboard') }}" data-active="{{ request()->routeIs('dashboard') ? '1' : '0' }}" class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-[11px] font-bold {{ request()->routeIs('dashboard') ? 'text-ink' : 'text-ink-muted' }}">
                    <x-ui.icon name="home" />
                    Games
                </a>
                <a href="{{ route('my-games.index') }}" data-active="{{ request()->routeIs('my-games.index') ? '1' : '0' }}" class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-[11px] font-bold {{ request()->routeIs('my-games.index') ? 'text-ink' : 'text-ink-muted' }}">
                    <x-ui.icon name="list" />
                    My games
                </a>
                <a href="{{ route('events.board') }}" data-active="{{ request()->routeIs('events.board') ? '1' : '0' }}" class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-[11px] font-bold {{ request()->routeIs('events.board') ? 'text-ink' : 'text-ink-muted' }}">
                    <x-ui.icon name="calendar" />
                    Events
                </a>
                <a href="{{ route('events.create') }}" data-active="{{ request()->routeIs('events.create') ? '1' : '0' }}" class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-[11px] font-bold {{ request()->routeIs('events.create') ? 'text-ink' : 'text-ink-muted' }}">
                    <x-ui.icon name="plus" />
                    Start
                </a>
            </div>
        </nav>
    @endauth
</div>
