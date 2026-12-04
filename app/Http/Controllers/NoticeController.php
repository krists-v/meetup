<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NoticeController extends Controller
{
    public function read(Request $request, string $notification): RedirectResponse|Response
    {
        $notice = $request->user()
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail();

        $notice->markAsRead();

        return $request->expectsJson()
            ? response()->noContent()
            : back();
    }

    public function dismiss(Request $request): RedirectResponse|Response
    {
        return $request->expectsJson()
            ? response()->noContent()
            : back();
    }
}
