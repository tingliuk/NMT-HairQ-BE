<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barber;
use App\Models\Location;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class BarberApiController extends Controller
{
    /**
     * Display all barbers at specific location.
     *
     * @param Location $location
     * @return JsonResponse
     */
    public function index(Location $location): JsonResponse
    {
        $locationName = $location->name;

        return response()->json([
            'success' => true,
            'message' => "Barbers for $locationName retrieved successfully.",
            'data' => $location->barbers,
        ]);
    }

    /**
     * Show single barber at specific location.
     *
     * @param Location $location
     * @param User $barber
     * @return JsonResponse
     */
    public function show(Location $location, User $barber): JsonResponse
    {
        $barbers = $location->barbers;

        if (! $barbers->contains('id', $barber->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Barber not found at this location.',
                'data' => [],
            ]);
        }

        $barber['services'] = $barber->barber->services;

        return response()->json([
            'success' => true,
            'message' => 'Barber retrieved successfully.',
            'data' => $barber,
        ]);
    }
}
