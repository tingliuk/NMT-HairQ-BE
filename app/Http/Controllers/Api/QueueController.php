<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barber;
use App\Models\Location;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QueueController extends Controller
{
    /**
     * Displays the join queue form to users.
     *
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        // Get location ID from request
        $locationId = (int) $request->query('location');
        $barberId = (int) $request->query('barber');

        try {
            // Get barbers for chosen location
            $barbers = Location::with(['barbers'])->findOrFail($locationId);

            // Get services based on chosen barber for the chosen location.
            $barber = $barbers->barbers->where('id', $barberId)->first();

            if (!$barber) {
                throw new ModelNotFoundException('Barber not found');
            }

            $services = Barber::findOrFail($barber->id)->services()->get();

            $response = [
                'barbers' => $barbers->barbers,
                'services' => $services,
            ];

            return response()->json($response);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
