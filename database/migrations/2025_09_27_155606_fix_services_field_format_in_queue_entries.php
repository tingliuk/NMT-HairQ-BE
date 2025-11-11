<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // FIX: Update queue entries with service IDs to full service objects
        $queueEntries = DB::table('queue_entries')
            ->whereNotNull('services')
            ->get();

        // Check if total_duration column exists (it may have been dropped in a later migration)
        $hasTotalDurationColumn = Schema::hasColumn('queue_entries', 'total_duration');

        foreach ($queueEntries as $entry) {
            $services = json_decode($entry->services, true);
            
            if (is_array($services)) {
                $updatedServices = [];
                $totalDuration = 0;
                $needsUpdate = false;
                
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
                                'category_id' => $serviceModel->category_id ?? null,
                            ];
                            $updatedServices[] = $serviceObject;
                            $totalDuration += $serviceModel->duration_minutes;
                            $needsUpdate = true; // Mark that we need to update
                        }
                    } elseif (is_array($service)) {
                        // Already a service object - check if it has all required fields
                        if (! isset($service['id']) || ! isset($service['name']) || ! isset($service['duration_minutes'])) {
                            // Incomplete service object - try to fetch from database
                            if (isset($service['id'])) {
                                $serviceModel = DB::table('services')->where('id', $service['id'])->first();
                                if ($serviceModel) {
                                    $updatedServices[] = [
                                        'id' => $serviceModel->id,
                                        'name' => $serviceModel->name,
                                        'duration_minutes' => $serviceModel->duration_minutes,
                                        'price' => $serviceModel->price ?? 0,
                                        'category_id' => $serviceModel->category_id ?? null,
                                    ];
                                    $totalDuration += $serviceModel->duration_minutes;
                                    $needsUpdate = true;
                                }
                            } else {
                                // Keep as is if we can't fix it
                                $updatedServices[] = $service;
                                $totalDuration += $service['duration_minutes'] ?? 0;
                            }
                        } else {
                            // Already a complete service object
                            $updatedServices[] = $service;
                            $totalDuration += $service['duration_minutes'] ?? 0;
                        }
                    }
                }
                
                // Only update if we actually changed something (converted service IDs to objects)
                if ($needsUpdate) {
                    $updateData = [
                        'services' => json_encode($updatedServices),
                    ];
                    
                    // Only update total_duration if the column exists
                    // (Note: total_duration is now calculated via accessor in the model,
                    // so this update is only for historical data consistency)
                    if ($hasTotalDurationColumn) {
                        $updateData['total_duration'] = $totalDuration;
                    }
                    
                    DB::table('queue_entries')
                        ->where('id', $entry->id)
                        ->update($updateData);
                }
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
