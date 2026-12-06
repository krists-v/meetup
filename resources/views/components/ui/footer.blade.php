<footer {{ $attributes->merge(['class' => 'footer']) }}>
    <a href="{{ url('/') }}" class="wordmark" aria-label="EJAM home">EJAM<span class="wordmark-dot">.</span></a>
    <p>Go meet your people.</p>
    <div class="footer-links">
        <a href="{{ route('games.index') }}">Play</a>
        <a href="{{ auth()->check() ? route('events.create') : route('register', ['next' => '/events/create']) }}">Host a game</a>
        <a href="{{ url('/#activities') }}">Activities</a>
        <a href="{{ route('leaderboard') }}">Leaderboard</a>
        <a href="{{ route('badges') }}">Badges</a>
        <a href="{{ route('how-it-works') }}">How it works</a>
        <a href="{{ url('/#faq') }}">FAQ</a>
        <a href="{{ route('privacy') }}">Privacy</a>
        <a href="{{ route('terms') }}">Terms</a>
        <a href="mailto:{{ config('app.contact_email') ?: 'hello@example.com' }}">Say hi</a>
    </div>
    <span class="copyright">© {{ now()->year }} EJAM · MADE FOR RIGA</span>
</footer>
