<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barber;
use App\Models\Location;
use App\Models\User;
use Illuminate\Http\JsonResponse;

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

        $barbers = [];
        foreach ($location->barbers as $barber) {
            $barbers[] = [
                'id' => $barber->barber->id,
                'name' => $barber->name,
                'status' => $barber->status,
            ];
        }


        return response()->json([
            'success' => true,
            'message' => "Barbers for $locationName retrieved successfully.",
            'data' => $barbers,
        ]);
    }

    /**
     * Show single barber at specific location.
     *
     * @param Location $location
     * @param User $barber
     * @return JsonResponse
     */
    public function show(Location $location, Barber $barber): JsonResponse
    {
        $barbers = $location->barbers;

        if (! $barbers->contains('id', $barber->user_id)) {
            return response()->json([
                'success' => false,
                'message' => 'Barber not found at this location.',
                'data' => [],
            ]);
        }

        $services = [];
        foreach ($barber->services as $service) {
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
            'message' => 'Barber retrieved successfully.',
            'data' => [
                'id' => $barber->id,
                'barber_name' => $barber->user->name,
                'services' => $services,
            ],
        ]);
    }
}
