<?php

namespace App\Console\Commands;

use App\Services\BarberAvailabilityService;
use Illuminate\Console\Command;

class SyncBarberAvailability extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'barbers:sync-availability 
                           {--location= : Sync for specific location ID only}
                           {--dry-run : Show what would be changed without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize barber availability status with their active shift schedules';

    /**
     * Execute the console command.
     */
    public function handle(BarberAvailabilityService $availabilityService): int
    {
        $locationId = $this->option('location');
        $dryRun = $this->option('dry-run');

        $this->info('🔄 Synchronizing barber availability with shift schedules...');
        
        if ($locationId) {
            $this->info("📍 Location ID: {$locationId}");
        }
        
        if ($dryRun) {
            $this->warn('🧪 DRY RUN MODE - No changes will be made');
        }

        try {
            if ($locationId) {
                // Sync for specific location
                $syncedCount = $this->syncForLocation($availabilityService, (int) $locationId, $dryRun);
            } else {
                // Sync for all locations
                $syncedCount = $availabilityService->syncAvailabilityFromShifts();
            }

            if ($dryRun) {
                $this->info("🧪 Would sync {$syncedCount} barber availability records");
            } else {
                $this->info("✅ Successfully synced {$syncedCount} barber availability records");
            }

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("❌ Error syncing barber availability: " . $e->getMessage());
            return self::FAILURE;
        }
    }

    /**
     * Sync availability for a specific location
     */
    private function syncForLocation(BarberAvailabilityService $availabilityService, int $locationId, bool $dryRun): int
    {
        // Get availability summary for the location
        $summary = $availabilityService->getAvailabilitySummary($locationId, now()->startOfDay(), now()->endOfDay());
        
        $syncedCount = 0;
        
        foreach ($summary as $barberData) {
            $barber = \App\Models\Barber::find($barberData['barber_id']);
            if (!$barber) continue;

            $currentAvailability = $barber->availability;
            $shouldBeAvailable = $barberData['is_available_now'];
            
            // Determine what the new availability should be
            $newAvailability = match (true) {
                $shouldBeAvailable => \App\Enums\BarberAvailability::AVAILABLE,
                $barberData['has_shift'] => \App\Enums\BarberAvailability::BUSY,
                default => $currentAvailability // Keep current if no shift logic applies
            };

            if ($currentAvailability !== $newAvailability) {
                $this->line("🔄 {$barberData['barber_name']}: {$currentAvailability->value} → {$newAvailability->value}");
                
                if (!$dryRun) {
                    $barber->update(['availability' => $newAvailability]);
                }
                
                $syncedCount++;
            } else {
                $this->line("✅ {$barberData['barber_name']}: {$currentAvailability->value} (no change needed)");
            }
        }

        return $syncedCount;
    }
}


