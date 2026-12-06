<?php

namespace App\Support;

use Illuminate\Http\Request;

class IntendedUrl
{
    public static function remember(Request $request): void
    {
        $next = $request->query('next');

        if (! is_string($next)) {
            return;
        }

        if (! str_starts_with($next, '/') || str_starts_with($next, '//') || str_contains($next, '\\') || str_contains($next, '://')) {
            return;
        }

        redirect()->setIntendedUrl(url($next));
    }
}
