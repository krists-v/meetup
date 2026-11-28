<div class="min-h-screen bg-canvas text-ink">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-white focus:px-3 focus:py-2">Skip to content</a>

    <x-ui.header />

    <div id="main">
        {{ $slot }}
    </div>

    <x-ui.footer @class(['mx-auto w-full max-w-content px-4 pt-2 sm:px-6', 'pb-24 sm:pb-8' => auth()->check(), 'pb-8' => auth()->guest()]) />

    @auth
        <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-canvas/80 backdrop-blur-md sm:hidden" style="padding-bottom: env(safe-area-inset-bottom)" aria-label="Mobile">
            <div class="relative grid grid-cols-5" x-data="motionIndicator" data-indicator="mobile-nav" data-indicator-mode="bar">
                <span class="motion-slide pointer-events-none absolute top-0 h-0.5 rounded-full bg-accent" x-ref="indicator" hidden aria-hidden="true"></span>
                <a href="{{ route('dashboard') }}" data-active="{{ request()->routeIs('dashboard') ? '1' : '0' }}" class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-medium {{ request()->routeIs('dashboard') ? 'text-accent' : 'text-ink-muted' }}">
                    <x-ui.icon name="home" />
                    Games
                </a>
                <a href="{{ route('my-games.index') }}" data-active="{{ request()->routeIs('my-games.index') ? '1' : '0' }}" class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-medium {{ request()->routeIs('my-games.index') ? 'text-accent' : 'text-ink-muted' }}">
                    <x-ui.icon name="list" />
                    My games
                </a>
                <a href="{{ route('games.index') }}" data-active="{{ request()->routeIs('games.index') ? '1' : '0' }}" class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-medium {{ request()->routeIs('games.index') ? 'text-accent' : 'text-ink-muted' }}">
                    <x-ui.icon name="calendar" />
                    What's on
                </a>
                <a href="{{ route('events.create') }}" data-active="{{ request()->routeIs('events.create') ? '1' : '0' }}" class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-medium {{ request()->routeIs('events.create') ? 'text-accent' : 'text-ink-muted' }}">
                    <x-ui.icon name="plus" />
                    Start
                </a>
                <a href="{{ route('profile.edit') }}" data-active="{{ request()->routeIs('profile.edit') ? '1' : '0' }}" class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-medium {{ request()->routeIs('profile.edit') ? 'text-accent' : 'text-ink-muted' }}">
                    <x-ui.icon name="users" />
                    Profile
                </a>
            </div>
        </nav>
    @endauth
</div>
