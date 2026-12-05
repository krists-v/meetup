<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Venue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VenueController extends Controller
{
    public function index(): View
    {
        return view('admin.venues', [
            'venues' => Venue::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Venue $venue): RedirectResponse
    {
        $visible = $request->boolean('is_visible');

        $venue->is_visible = $visible;
        $venue->save();

        return back()->with('status', $visible ? $venue->name.' is on the map.' : $venue->name.' is hidden.');
    }
}
