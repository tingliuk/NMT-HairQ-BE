<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Update existing records to calculate total_duration from services
        DB::table('queue_entries')->whereNull('total_duration')->orWhere('total_duration', 0)->chunkById(100, function ($entries) {
            foreach ($entries as $entry) {
                $services = json_decode($entry->services, true);
                $totalDuration = 0;
                
                if (is_array($services)) {
                    foreach ($services as $service) {
                        $totalDuration += $service['duration_minutes'] ?? 0;
                    }
                }
                
                DB::table('queue_entries')
                    ->where('id', $entry->id)
                    ->update(['total_duration' => $totalDuration]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No need to reverse this data migration
    }
};
