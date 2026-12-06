<?php

use App\Http\Controllers\Admin\VenueController as AdminVenueController;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\BadgeController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\CommunityEventController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventPhotoController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\MyGamesController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RosterController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\VenueController;
use Illuminate\Support\Facades\Route;

Route::get('/', [EventController::class, 'home'])->name('home');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::get('/manifest.webmanifest', function () {
    return response(file_get_contents(public_path('manifest.webmanifest')), 200, [
        'Content-Type' => 'application/manifest+json',
    ]);
})->name('manifest');

Route::view('/how-it-works', 'how-it-works')->name('how-it-works');
Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::view('/terms', 'legal.terms')->name('terms');

Route::get('/badges', BadgeController::class)->name('badges');
Route::get('/leaderboard', LeaderboardController::class)->name('leaderboard');

Route::get('/games', [EventController::class, 'index'])->name('games.index');
Route::get('/events', [CommunityEventController::class, 'index'])->name('events.board');
Route::get('/happenings/{communityEvent}/calendar.ics', [CommunityEventController::class, 'calendar'])->name('community-events.calendar');
Route::get('/happenings/{communityEvent}/cover', [CommunityEventController::class, 'cover'])->name('community-events.cover');
Route::get('/happenings/{communityEvent}', [CommunityEventController::class, 'show'])->name('community-events.show');
Route::get('/venues', [VenueController::class, 'index'])->name('venues.index');
Route::get('/bored', [EventController::class, 'bored'])->name('bored');

Route::get('/avatars/{user}', [AvatarController::class, 'show'])->name('avatars.show');

Route::get('/games/{event}/photo', [EventPhotoController::class, 'show'])->name('events.photo');

Route::match(['get', 'post'], '/events/{event}/join', [EventController::class, 'join'])
    ->middleware('throttle:writes')
    ->name('events.join');

Route::get('/events/{event}/calendar.ics', [EventController::class, 'calendar'])
    ->name('events.calendar');

Route::get('/calendar/{token}.ics', [CalendarController::class, 'feed'])
    ->where('token', '[A-Za-z0-9]{40}')
    ->middleware('throttle:writes')
    ->name('calendar.feed');

Route::get('/invite/{token}', [EventController::class, 'invite'])
    ->middleware('throttle:writes')
    ->name('events.invite');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [EventController::class, 'dashboard'])->name('dashboard');
    Route::get('/my-games', [MyGamesController::class, 'index'])->name('my-games.index');

    Route::get('/places/search', [PlaceController::class, 'search'])
        ->middleware('throttle:places')
        ->name('places.search');

    Route::get('/venues/{venue}/details', [VenueController::class, 'details'])
        ->middleware('throttle:places')
        ->name('venues.details');

    Route::post('/venues/map-error', [VenueController::class, 'mapError'])
        ->middleware('throttle:places')
        ->name('venues.map-error');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/venues', [AdminVenueController::class, 'index'])->name('venues.index');
        Route::patch('/venues/{venue}', [AdminVenueController::class, 'update'])
            ->middleware('throttle:writes')
            ->name('venues.update');
    });

    Route::get('/events/new', [CommunityEventController::class, 'create'])->name('community-events.create');
    Route::post('/events/new', [CommunityEventController::class, 'store'])
        ->middleware('throttle:community-events')
        ->name('community-events.store');
    Route::get('/happenings/{communityEvent}/edit', [CommunityEventController::class, 'edit'])->name('community-events.edit');
    Route::put('/happenings/{communityEvent}', [CommunityEventController::class, 'update'])
        ->middleware('throttle:writes')
        ->name('community-events.update');
    Route::delete('/happenings/{communityEvent}', [CommunityEventController::class, 'destroy'])
        ->middleware('throttle:writes')
        ->name('community-events.destroy');

    Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])
        ->middleware('throttle:events')
        ->name('events.store');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
    Route::put('/events/{event}', [EventController::class, 'update'])
        ->middleware('throttle:writes')
        ->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])
        ->middleware('throttle:writes')
        ->name('events.destroy');
    Route::post('/events/{event}/roster/{user}/confirm', [RosterController::class, 'confirm'])
        ->middleware('throttle:writes')
        ->name('events.roster.confirm');
    Route::post('/events/{event}/roster/{user}/decline', [RosterController::class, 'decline'])
        ->middleware('throttle:writes')
        ->name('events.roster.decline');
    Route::delete('/events/{event}/roster/{user}', [RosterController::class, 'remove'])
        ->middleware('throttle:writes')
        ->name('events.roster.remove');
    Route::post('/events/{event}/roster/{user}/attendance', [RosterController::class, 'attendance'])
        ->middleware('throttle:writes')
        ->name('events.roster.attendance');
    Route::post('/events/{event}/rsvp', [EventController::class, 'rsvp'])
        ->middleware('throttle:writes')
        ->name('events.rsvp');
    Route::post('/events/{event}/player-call', [EventController::class, 'playerCall'])
        ->middleware('throttle:writes')
        ->name('events.player-call');
    Route::post('/events/{event}/repeat', [EventController::class, 'repeat'])
        ->middleware('throttle:writes')
        ->name('events.repeat');
    Route::post('/events/{event}/options/{option}/vote', [EventController::class, 'vote'])
        ->middleware('throttle:writes')
        ->name('events.options.vote');
    Route::post('/events/{event}/options/{option}/lock', [EventController::class, 'lock'])
        ->middleware('throttle:writes')
        ->name('events.options.lock');
    Route::get('/events/{event}/chat', [CommentController::class, 'index'])
        ->name('events.comments.index');
    Route::post('/events/{event}/comments', [CommentController::class, 'store'])
        ->middleware('throttle:comments')
        ->name('events.comments.store');
    Route::post('/events/{event}/comments/{comment}/reactions', [CommentController::class, 'react'])
        ->middleware('throttle:writes')
        ->name('events.comments.react');
    Route::delete('/events/{event}/comments/{comment}', [CommentController::class, 'destroy'])
        ->middleware('throttle:writes')
        ->name('events.comments.destroy');

    Route::get('/players/{user}', [PlayerController::class, 'show'])->name('players.show');
    Route::post('/players/{user}/report', [PlayerController::class, 'report'])
        ->middleware('throttle:reports')
        ->name('players.report');
    Route::post('/players/{user}/block', [PlayerController::class, 'block'])
        ->middleware('throttle:writes')
        ->name('players.block');
    Route::delete('/players/{user}/block', [PlayerController::class, 'unblock'])
        ->middleware('throttle:writes')
        ->name('players.unblock');

    Route::post('/notifications/{notification}/read', [NoticeController::class, 'read'])
        ->name('notifications.read');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/calendar', [ProfileController::class, 'resetCalendar'])
        ->middleware('throttle:writes')
        ->name('profile.calendar.reset');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::post('/notices/dismiss', [NoticeController::class, 'dismiss'])
    ->name('notices.dismiss');

Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');

require __DIR__.'/auth.php';
