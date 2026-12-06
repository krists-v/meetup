<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('join-requests:expire')->everyMinute()->withoutOverlapping(5);
Schedule::command('games:remind')->everyMinute()->withoutOverlapping(5);
Schedule::command('external:padel-api')->dailyAt('06:00')->timezone('Europe/Riga')->withoutOverlapping();
Schedule::command('venues:refresh-coords')->monthlyOn(1, '05:00')->timezone('Europe/Riga')->withoutOverlapping();
Schedule::command('venues:import-google')->weeklyOn(1, '05:30')->timezone('Europe/Riga')->withoutOverlapping();
Schedule::command('badges:sync')->dailyAt('03:15')->timezone('Europe/Riga')->withoutOverlapping();
Schedule::command('leaderboard:close')->monthlyOn(1, '00:15')->timezone('Europe/Riga')->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
