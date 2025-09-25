<?php

namespace App\Console\Commands;

use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Console\Command;

class AutoCompleteShifts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shifts:auto-complete-shifts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mark scheduled shifts as completed when their end time has passed (skip cancelled)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = Carbon::now('Australia/Perth');

        $updated = Shift::query()
            ->where('status', 'scheduled')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', $now->format('Y-m-d H:i:s'))
            ->update(['status' => 'completed', 'updated_at' => now()]);

        $this->info("Updated {$updated} shift(s) to completed.");

        return self::SUCCESS;
    }
}
