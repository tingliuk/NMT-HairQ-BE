<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\JsonResponse;

class LocationApiController extends Controller
{
    public function index() : JsonResponse
    {
        $locations = Location::query()
            ->select(['id','name','address','phone','email','opening_hours','status'])
            ->get()
            ->map(function (Location $l) {
                return [
                    'id' => $l->id,
                    'name' => $l->name,
                    'address' => $l->address,
                    'phone' => $l->phone,
                    'email' => $l->email,
                    'opening_hours' => $l->opening_hours,
                    'status' => $l->status,
                    'is_open' => $l->isCurrentlyOpen(),
                    'barbers_count' => $l->getBarbersCountAttribute(),
                    'current_wait_time' => $l->getCurrentWaitTime(),
                ];
            });

        return response()->json([
            'success' => true,
            'message' => 'Locations retrieved successfully',
            'data' => $locations,
        ], 200);
    }

    public function show(Location $location) : JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Data retrieved successfully',
            'data' => [
                'id' => $location->id,
                'name' => $location->name,
                'address' => $location->address,
                'phone' => $location->phone,
                'email' => $location->email,
                'opening_hours' => $location->opening_hours,
                'status' => $location->status,
                'is_open' => $location->isCurrentlyOpen(),
                'barbers_count' => $location->getBarbersCountAttribute(),
                'current_wait_time' => $location->getCurrentWaitTime(),
            ],
        ], 200);
    }
}
