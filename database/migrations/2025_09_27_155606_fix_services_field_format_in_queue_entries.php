<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // ✅ FIX: Update queue entries with service IDs to full service objects
        $queueEntries = DB::table('queue_entries')
            ->whereNotNull('services')
            ->get();

        foreach ($queueEntries as $entry) {
            $services = json_decode($entry->services, true);
            
            if (is_array($services)) {
                $updatedServices = [];
                $totalDuration = 0;
                
                foreach ($services as $service) {
                    if (is_numeric($service)) {
                        // Service ID - fetch full service data
                        $serviceModel = DB::table('services')->where('id', $service)->first();
                        if ($serviceModel) {
                            $serviceObject = [
                                'id' => $serviceModel->id,
                                'name' => $serviceModel->name,
                                'duration_minutes' => $serviceModel->duration_minutes,
                                'price' => $serviceModel->price ?? 0,
                                'category_id' => $serviceModel->category_id ?? null
                            ];
                            $updatedServices[] = $serviceObject;
                            $totalDuration += $serviceModel->duration_minutes;
                        }
                    } elseif (is_array($service)) {
                        // Already a service object
                        $updatedServices[] = $service;
                        $totalDuration += $service['duration_minutes'] ?? 0;
                    }
                }
                
                // Update the entry with proper service objects and total_duration
                DB::table('queue_entries')
                    ->where('id', $entry->id)
                    ->update([
                        'services' => json_encode($updatedServices),
                        'total_duration' => $totalDuration
                    ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No rollback needed for data updates
    }
};