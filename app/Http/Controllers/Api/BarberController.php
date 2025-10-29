<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\JsonResponse;

class BarberController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(string $locationId): JsonResponse
    {
        $locationWithBarbers = Location::with('barbers')->find((int) $locationId);

        if (! $locationWithBarbers) {
            return response()->json([
                'success' => false,
                'message' => 'Location not found',
                'data' => [],
            ], 404);
        }

        $locationName = $locationWithBarbers->name;

        return response()->json([
            'success' => true,
            'message' => "Barbers for $locationName retrieved successfully.",
            'data' => $locationWithBarbers,
        ]);
    }
}
