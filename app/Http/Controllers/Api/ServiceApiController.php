<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Service;
use Illuminate\Http\JsonResponse;

class ServiceApiController extends Controller
{
    /**
     * Displays all services for a specific location.
     *
     * @param Location $location
     * @return JsonResponse
     */
    public function index(Location $location): JsonResponse
    {
        $locationName = $location->name;

        $services = [];
        foreach ($location->services as $service) {
            $services[] = [
                'id' => $service->id,
                'name' => $service->name,
                'category' => $service->category->name,
                'description' => $service->description,
                'duration_minutes' => $service->duration_minutes,
                'price' => $service->price,
            ];
        }

        return response()->json([
            'success' => true,
            'message' => "Services at $locationName retrieved successfully.",
            'data' => $services,
        ]);
    }

    /**
     * Show a single service at a specific location.
     *
     * @param Location $locationId
     * @param Service $serviceId
     * @return JsonResponse
     */
    public function show(Location $location, Service $service): JsonResponse
    {
        $services = $location->services;

        if (! $services->contains($service)) {
            return response()->json([
                'success' => false,
                'message' => 'Service not found at this location.',
                'data' => [],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Service retrieved successfully.',
            'data' => [
                'id' => $service->id,
                'name' => $service->name,
                'category' => $service->category->name,
                'description' => $service->description,
                'duration_minutes' => $service->duration_minutes,
                'price' => $service->price,
            ],
        ]);
    }
}
