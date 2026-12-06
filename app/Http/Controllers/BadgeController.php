<?php

namespace App\Http\Controllers;

use App\Services\BadgeService;
use Illuminate\View\View;

class BadgeController extends Controller
{
    public function __invoke(): View
    {
        return view('badges.index', [
            'catalog' => BadgeService::catalog(),
            'champions' => BadgeService::CHAMPIONS,
        ]);
    }
}
