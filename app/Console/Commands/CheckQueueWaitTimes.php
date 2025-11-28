<?php

namespace App\Console\Commands;

use App\Models\QueueEntry;
use App\Services\QueueMqttService;
use App\Services\QueueService;
use Illuminate\Console\Command;

class CheckQueueWaitTimes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'queue:check-wait-times';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check queue entries and send in-app notifications when wait time is less than 30 minutes';

    protected QueueService $queueService;
    protected QueueMqttService $mqttService;

    public function __construct(QueueService $queueService, QueueMqttService $mqttService)
    {
        parent::__construct();
        $this->queueService = $queueService;
        $this->mqttService = $mqttService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking queue entries for wait times < 30 minutes...');

        // Get all active queue entries that haven't been notified yet
        $queueEntries = QueueEntry::whereIn('status', ['waiting'])
            ->whereNull('notified_at')
            ->with(['location', 'barber.user', 'customer'])
            ->get();

        $this->info("Found {$queueEntries->count()} queue entry(ies) with status 'waiting' and no notification sent.");

        $notifiedCount = 0;

        foreach ($queueEntries as $entry) {
            // Calculate current wait time
            $waitTime = $entry->estimated_wait_time;

            $this->info("Queue entry {$entry->id}: Customer: {$entry->customer_name}, Wait time: {$waitTime} minutes, Status: {$entry->status}");

            // If wait time is less than 30 minutes, send notification
            if ($waitTime < 30 && $waitTime >= 0) {
                $this->info("Wait time is {$waitTime} minutes (< 30) - sending notification");

                // Send in-app notification via MQTT
                $this->mqttService->handleCustomerWaitTimeNotification($entry);

                // Mark as notified
                $entry->update([
                    'notified_at' => now(),
                    'status' => 'notified', // Change status to notified
                ]);

                $notifiedCount++;
            } else {
                $this->warn("  ✗ Wait time is {$waitTime} minutes (>= 30) - skipping");
            }
        }

        $this->info("Sent {$notifiedCount} notification(s).");

        return self::SUCCESS;
    }
}
