<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\JsonResponse;

class ServiceApiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(string $locationId): JsonResponse
    {
        $locationWithServices = Location::with('services')->find((int) $locationId);

        if (! $locationWithServices) {
            return response()->json([
                'success' => false,
                'message' => 'Location not found.',
                'data' => [],
            ], 404);
        }

        $locationName = $locationWithServices->name;

        return response()->json([
            'success' => true,
            'message' => "Services at $locationName retrieved successfully.",
            'data' => $locationWithServices->services,
        ]);
    }

    public function show(string $locationId, string $serviceId): JsonResponse
    {
        $service = Location::find((int) $locationId)->services()->find((int) $serviceId);

        if (! $service) {
            return response()->json([
                'success' => false,
                'message' => 'Service not found at this location.',
                'data' => [],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Service retrieved successfully.',
            'data' => $service,
        ]);
    }
}
