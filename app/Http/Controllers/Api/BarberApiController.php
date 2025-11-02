<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\JsonResponse;

class BarberApiController extends Controller
{
    /**
     * Display all barbers at specific location.
     *
     * @param string $locationId
     * @return JsonResponse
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
            'data' => $locationWithBarbers->barbers,
        ]);
    }

    /**
     * Show single barber at specific location.
     *
     * @param string $locationId
     * @param string $barberId
     * @return JsonResponse
     */
    public function show(string $locationId, string $barberId): JsonResponse
    {
        $barber = Location::find((int) $locationId)->barbers()->find((int) $barberId);

        if (! $barber) {
            return response()->json([
                'success' => false,
                'message' => 'Barber not found at this location.',
                'data' => [],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Barber retrieved successfully.',
            'data' => $barber,
        ]);
    }
}
