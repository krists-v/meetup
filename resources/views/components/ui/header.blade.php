<header data-app-header class="site-header" x-data="{ open: false }">
    <div class="site-header-bar">
    <a href="{{ url('/') }}" class="wordmark" aria-label="EJAM home">EJAM<span class="wordmark-dot">.</span></a>

    @auth
        <nav class="app-nav" aria-label="Primary">
            <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Games</a>
            <a href="{{ route('my-games.index') }}" @if (request()->routeIs('my-games.index')) aria-current="page" @endif>My games</a>
            <a href="{{ route('games.index') }}" @if (request()->routeIs('games.index')) aria-current="page" @endif>What's on</a>
            <a href="{{ route('events.board') }}" @if (request()->routeIs('events.board')) aria-current="page" @endif>Events</a>
            <a href="{{ route('venues.index') }}" @if (request()->routeIs('venues.index')) aria-current="page" @endif>Venues</a>
            <a href="{{ route('leaderboard') }}" @if (request()->routeIs('leaderboard')) aria-current="page" @endif>Board</a>
        </nav>
        <div class="header-actions">
            <a class="header-cta" href="{{ route('events.create') }}">Start a game <x-ui.icon name="arrow-up-right" class="h-4 w-4" /></a>
            <div class="relative" x-data="{ menu: false }" @keydown.escape.window="menu = false">
                <button type="button" class="inline-flex items-center gap-2 rounded-full py-1 pe-1 ps-1 hover:bg-mist focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink" @click="menu = ! menu" :aria-expanded="menu.toString()" aria-haspopup="menu">
                    <x-ui.avatar :name="auth()->user()->name" :user="auth()->user()" size="meta" />
                    <span class="hidden max-w-32 truncate text-sm font-bold sm:inline">{{ auth()->user()->name }}</span>
                </button>
                <div x-show="menu" x-cloak x-transition.opacity.duration.150ms @click.outside="menu = false" class="absolute end-0 mt-2 w-48 rounded-card border border-line bg-white py-1 shadow-lift" role="menu">
                    <a href="{{ route('venues.index') }}" class="block px-4 py-2.5 text-sm font-semibold text-ink hover:bg-mist sm:hidden" role="menuitem">Venues</a>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.venues.index') }}" class="block px-4 py-2.5 text-sm font-semibold text-ink hover:bg-mist" role="menuitem">Review venues</a>
                    @endif
                    <a href="{{ route('leaderboard') }}" class="block px-4 py-2.5 text-sm font-semibold text-ink hover:bg-mist" role="menuitem">Leaderboard</a>
                    <a href="{{ route('badges') }}" class="block px-4 py-2.5 text-sm font-semibold text-ink hover:bg-mist" role="menuitem">Badges</a>
                    <a href="{{ route('profile.edit') }}" class="block px-4 py-2.5 text-sm font-semibold text-ink hover:bg-mist" role="menuitem">Profile</a>
                    <button type="button" data-install-menu class="block min-h-11 w-full px-4 py-2.5 text-start text-sm font-semibold text-ink hover:bg-mist" role="menuitem" @click="menu = false; document.dispatchEvent(new CustomEvent('ejam-install-open'))">Get the app</button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="block w-full px-4 py-2.5 text-start text-sm font-semibold text-ink hover:bg-mist" role="menuitem">Log out</button>
                    </form>
                </div>
            </div>
        </div>
    @else
        <nav class="main-nav" :class="{ 'nav-open': open }" aria-label="Primary">
            <a href="{{ route('games.index') }}" @click="open = false">Find a game</a>
            <a href="{{ route('events.board') }}" @click="open = false">Events</a>
            <a href="{{ route('venues.index') }}" @click="open = false">Venues</a>
            <a href="{{ url('/#activities') }}" @click="open = false">Activities</a>
            <a href="{{ route('how-it-works') }}" @click="open = false">How it works</a>
            <a href="{{ route('badges') }}" @click="open = false">Badges</a>
            <a href="{{ route('leaderboard') }}" @click="open = false">Leaderboard</a>
            <a href="{{ url('/#faq') }}" @click="open = false">FAQ</a>
            <a class="nav-guest" href="{{ route('login') }}" @click="open = false">Log in</a>
            <a class="nav-guest" href="{{ route('register') }}" @click="open = false">Sign up</a>
            <a class="nav-guest" href="{{ route('register', ['next' => '/events/create']) }}" @click="open = false">Host a game</a>
        </nav>
        <div class="header-actions">
            <a class="host-link can-hide" href="{{ route('register', ['next' => '/events/create']) }}">Host a game <x-ui.icon name="plus" class="h-4 w-4" /></a>
            <a class="host-link" href="{{ route('login') }}">Log in</a>
            <a class="host-link" href="{{ route('register') }}">Sign up</a>
            <a class="header-cta" href="{{ route('games.index') }}">Let's play <x-ui.icon name="arrow-up-right" class="h-4 w-4" /></a>
        </div>
        <button type="button" class="menu-toggle" @click="open = ! open" :aria-expanded="open.toString()" :aria-label="open ? 'Close menu' : 'Open menu'">
            <span x-show="! open"><x-ui.icon name="menu" class="h-6 w-6" /></span>
            <span x-show="open" x-cloak><x-ui.icon name="x" class="h-6 w-6" /></span>
        </button>
    @endauth
    </div>
</header>
