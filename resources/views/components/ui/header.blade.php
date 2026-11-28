@php
    $onHome = request()->routeIs('home');
    $link = $onHome
        ? 'rounded-control px-3 py-2 text-sm font-medium text-white/80 hover:bg-white/10 hover:text-white'
        : 'rounded-control px-3 py-2 text-sm font-medium text-ink-muted hover:bg-mist hover:text-ink';
    $current = 'rounded-control bg-accent px-3 py-2 text-sm font-semibold text-ink';
@endphp

<header data-app-header @class([
    'sticky top-0 z-30 border-b backdrop-blur-md',
    'border-white/10 bg-ink/80' => $onHome,
    'border-line bg-canvas/80 shadow-card' => ! $onHome,
])>
    <div class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-4 px-4 sm:px-6">
        <x-ui.wordmark href="{{ url('/') }}" :tone="$onHome ? 'light' : 'ink'" />

        @auth
            <nav class="hidden items-center gap-1 sm:flex" aria-label="Primary">
                <a href="{{ route('dashboard') }}" @class([$current => request()->routeIs('dashboard'), $link => ! request()->routeIs('dashboard')])>Games</a>
                <a href="{{ route('my-games.index') }}" @class([$current => request()->routeIs('my-games.index'), $link => ! request()->routeIs('my-games.index')])>My games</a>
                <a href="{{ route('games.index') }}" @class([$current => request()->routeIs('games.index'), $link => ! request()->routeIs('games.index')])>What's on</a>
                <a href="{{ route('events.create') }}" @class([$current => request()->routeIs('events.create'), $link => ! request()->routeIs('events.create')])>Start a game</a>
            </nav>

            <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                <button type="button" @class(['inline-flex items-center gap-2 rounded-full py-1 pe-2 ps-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink', 'hover:bg-white/10' => $onHome, 'hover:bg-mist' => ! $onHome]) @click="open = ! open" :aria-expanded="open.toString()" aria-haspopup="menu">
                    <x-ui.avatar :name="auth()->user()->name" :user="auth()->user()" size="meta" />
                    <span @class(['hidden max-w-32 truncate text-sm font-medium sm:inline', 'text-white' => $onHome, 'text-ink' => ! $onHome])>{{ auth()->user()->name }}</span>
                </button>
                <div x-show="open" x-cloak x-transition.opacity.duration.150ms @click.outside="open = false" class="absolute end-0 mt-2 w-48 rounded-card border border-line bg-white py-1 shadow-lift" role="menu">
                    <a href="{{ route('profile.edit') }}" class="block px-4 py-2.5 text-sm text-ink hover:bg-mist" role="menuitem">Profile</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="block w-full px-4 py-2.5 text-start text-sm text-ink hover:bg-mist" role="menuitem">Log out</button>
                    </form>
                </div>
            </div>
        @else
            <div class="flex items-center gap-2">
                <a href="{{ route('login') }}" @class([$current => request()->routeIs('login'), $link => ! request()->routeIs('login')])>Log in</a>
                <a href="{{ route('register') }}" @class([$current => request()->routeIs('register'), $link => ! request()->routeIs('register')])>Sign up</a>
            </div>
        @endauth
    </div>
</header>
