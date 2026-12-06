<?php

namespace App\Http\Controllers;

use App\Services\Leaderboard;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function __invoke(Request $request, Leaderboard $board): View
    {
        $month = $board->month();
        $standings = $board->standings($month);
        $user = $request->user();

        return view('leaderboard.index', [
            'month' => $month,
            'played' => $standings['played']->take(10),
            'hosts' => $standings['hosts']->take(10),
            'venues' => $standings['venues']->take(10),
            'you' => $user === null ? null : [
                'played' => $board->rank($standings['played'], $user->id),
                'hosts' => $board->rank($standings['hosts'], $user->id),
            ],
            'previous' => $board->champions($month->copy()->subMonth()),
        ]);
    }
}
