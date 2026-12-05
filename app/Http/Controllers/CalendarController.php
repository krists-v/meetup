<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\GameCalendar;
use Illuminate\Http\Response;

class CalendarController extends Controller
{
    public function feed(string $token): Response
    {
        $user = User::query()->where('calendar_token', $token)->firstOrFail();

        return response(GameCalendar::feed($user->calendarEvents()), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="ejam.ics"',
        ]);
    }
}
