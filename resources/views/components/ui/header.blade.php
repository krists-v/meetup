<header data-app-header class="site-header" x-data="{ open: false }">
    <div class="site-header-bar">
        <a href="{{ auth()->check() ? route('dashboard') : url('/') }}" class="wordmark" aria-label="{{ auth()->check() ? 'Your games' : 'EJAM home' }}">EJAM<span class="wordmark-dot">.</span></a>

        @auth
            <nav class="app-nav" aria-label="Primary">
                <a href="{{ route('games.index') }}" @if (request()->routeIs('games.index')) aria-current="page" @endif>Play</a>
                <a href="{{ route('events.board') }}" @if (request()->routeIs('events.board')) aria-current="page" @endif>Events</a>
                <a href="{{ route('venues.index') }}" @if (request()->routeIs('venues.index')) aria-current="page" @endif>Venues</a>
                <a href="{{ route('leaderboard') }}" @if (request()->routeIs('leaderboard')) aria-current="page" @endif>Leaderboard</a>
                <a href="{{ route('my-games.index') }}" @if (request()->routeIs('my-games.index')) aria-current="page" @endif>My games</a>
            </nav>
            <div class="header-actions">
                <a class="header-cta" href="{{ route('events.create') }}">Start a game <x-ui.icon name="arrow-up-right" class="h-4 w-4" /></a>
                <x-ui.menu button-class="avatar-trigger">
                    <x-slot name="trigger">
                        <x-ui.avatar :name="auth()->user()->name" :user="auth()->user()" size="meta" />
                        <span class="header-name">{{ auth()->user()->name }}</span>
                    </x-slot>
                    <a href="{{ route('venues.index') }}" class="nav-menu-item nav-menu-compact" role="menuitem">Venues</a>
                    <a href="{{ route('leaderboard') }}" class="nav-menu-item nav-menu-compact" role="menuitem">Leaderboard</a>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.venues.index') }}" class="nav-menu-item" role="menuitem">Review venues</a>
                    @endif
                    <a href="{{ route('badges') }}" class="nav-menu-item" role="menuitem">Badges</a>
                    <a href="{{ route('profile.edit') }}" class="nav-menu-item" role="menuitem">Profile</a>
                    <button type="button" data-install-menu class="nav-menu-item" role="menuitem" @click="document.dispatchEvent(new CustomEvent('ejam-install-open'))">Get the app</button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="nav-menu-item" role="menuitem">Log out</button>
                    </form>
                </x-ui.menu>
            </div>
        @else
            <nav class="main-nav" :class="{ 'nav-open': open }" aria-label="Primary">
                <a href="{{ route('games.index') }}" @if (request()->routeIs('games.index')) aria-current="page" @endif @click="open = false">Play</a>
                <a href="{{ route('events.board') }}" @if (request()->routeIs('events.board')) aria-current="page" @endif @click="open = false">Events</a>
                <a href="{{ route('venues.index') }}" @if (request()->routeIs('venues.index')) aria-current="page" @endif @click="open = false">Venues</a>
                <span class="guest-more">
                    <x-ui.menu align="start" button-class="nav-menu-button" @class(['is-current' => request()->routeIs('leaderboard', 'badges', 'how-it-works')])>
                        <x-slot name="trigger">
                            More
                            <x-ui.icon name="chevron-down" class="h-4 w-4" />
                        </x-slot>
                        <a href="{{ route('leaderboard') }}" class="nav-menu-item" role="menuitem">Leaderboard</a>
                        <a href="{{ route('badges') }}" class="nav-menu-item" role="menuitem">Badges</a>
                        <a href="{{ route('how-it-works') }}" class="nav-menu-item" role="menuitem">How it works</a>
                        <a href="{{ url('/#faq') }}" class="nav-menu-item" role="menuitem">FAQ</a>
                    </x-ui.menu>
                </span>
                <a class="nav-mobile-only" href="{{ route('leaderboard') }}" @click="open = false">Leaderboard</a>
                <a class="nav-mobile-only" href="{{ route('badges') }}" @click="open = false">Badges</a>
                <a class="nav-mobile-only" href="{{ route('how-it-works') }}" @click="open = false">How it works</a>
                <a class="nav-mobile-only" href="{{ url('/#faq') }}" @click="open = false">FAQ</a>
                <a class="header-cta nav-join" href="{{ route('register') }}" @click="open = false">Join free</a>
            </nav>
            <div class="header-actions">
                <div class="guest-desktop-actions">
                    <a class="host-link" href="{{ route('login') }}">Log in</a>
                    <a class="header-cta" href="{{ route('register') }}">Join free</a>
                </div>
                <div class="guest-mobile-actions">
                    <x-ui.menu label="Log in or sign up" button-class="account-trigger">
                        <x-slot name="trigger">
                            <x-ui.icon name="user" class="h-5 w-5" />
                        </x-slot>
                        @if (filled(config('services.google.client_id')))
                            <a href="{{ route('auth.google.redirect') }}" class="nav-menu-item" role="menuitem">Continue with Google</a>
                        @endif
                        <a href="{{ route('login') }}" class="nav-menu-item" role="menuitem">Log in</a>
                        <a href="{{ route('register') }}" class="nav-menu-item" role="menuitem">Sign up</a>
                    </x-ui.menu>
                </div>
            </div>
            <button type="button" class="menu-toggle" @click="open = ! open" :aria-expanded="open.toString()" :aria-label="open ? 'Close menu' : 'Open menu'">
                <span x-show="! open"><x-ui.icon name="menu" class="h-6 w-6" /></span>
                <span x-show="open" x-cloak><x-ui.icon name="x" class="h-6 w-6" /></span>
            </button>
        @endauth
    </div>
</header>
