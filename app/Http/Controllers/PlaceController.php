<?php

namespace App\Http\Controllers;

use App\Services\GooglePlaces;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlaceController extends Controller
{
    public function search(Request $request, GooglePlaces $places): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        $session = (string) $request->query('session', '');

        return response()->json($places->autocomplete($query, $session));
    }
}
