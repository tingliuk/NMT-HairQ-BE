<?php

namespace App\Console\Commands;

use App\Models\QueueEntry;
use App\Services\FcmService;
use Illuminate\Console\Command;

class TestFcmNotification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fcm:test 
                            {--token= : FCM device token to send notification to}
                            {--queue-id= : Queue entry ID to send notification for}
                            {--title= : Notification title (default: "Your Turn!")}
                            {--body= : Notification body}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test sending FCM push notification to a device token or queue entry';

    /**
     * Execute the console command.
     */
    public function handle(FcmService $fcmService): int
    {
        $token = $this->option('token');
        $queueId = $this->option('queue-id');
        $title = $this->option('title') ?? "You're Next!";
        $body = $this->option('body');

        // If queue-id is provided, use the existing sendQueueNotification method
        if ($queueId) {
            $queueEntry = QueueEntry::find($queueId);
            
            if (! $queueEntry) {
                $this->error("Queue entry with ID {$queueId} not found.");

                return Command::FAILURE;
            }

            $serviceName = $queueEntry->service_names_string ?? 'Service';
            $customerName = $queueEntry->customer_name ?? 'Customer';

            // Calculate current wait time
            $waitTime = $queueEntry->estimated_wait_time;

            $this->info("Queue entry #{$queueId}: Customer: {$customerName}, Wait time: {$waitTime} minutes, Status: {$queueEntry->status}");

            // If wait time is less than 30 minutes, send notification (same as CheckQueueWaitTimes)
            if ($waitTime < 30 && $waitTime >= 0) {
                $this->info("Wait time is {$waitTime} minutes (< 30) - sending notification");

                $success = $fcmService->sendQueueNotification(
                    $queueEntry->id,
                    $customerName,
                    $serviceName
                );

                if ($success) {
                    $this->info('✅ Notification sent successfully!');

                    return Command::SUCCESS;
                } else {
                    $this->error('❌ Failed to send notification. Check logs for details.');

                    return Command::FAILURE;
                }
            } else {
                $this->warn("  ✗ Wait time is {$waitTime} minutes (>= 30) - skipping notification");
                $this->info('💡 Notification will only be sent when wait time is less than 30 minutes.');

                return Command::FAILURE;
            }
        }

        // If token is provided, send directly to that token
        if ($token) {
            if (! $body) {
                $body = "This is a test notification from HairQ queue system.";
            }

            $this->info("Sending test notification to token...");
            $this->info("Token: " . substr($token, 0, 50) . "...");

            $data = [
                'queue_entry_id' => '0',
                'customer_name' => 'Test User',
                'service_name' => 'Test Service',
                'action' => 'test',
            ];

            $success = $fcmService->sendNotifications([$token], $title, $body, $data);

            if ($success) {
                $this->info('✅ Notification sent successfully!');

                return Command::SUCCESS;
            } else {
                $this->error('❌ Failed to send notification. Check logs for details.');

                return Command::FAILURE;
            }
        }

        // No options provided, show help
        $this->error('Please provide either --token or --queue-id option.');
        $this->info('');
        $this->info('Examples:');
        $this->info('  php artisan fcm:test --token="YOUR_FCM_TOKEN"');
        $this->info('  php artisan fcm:test --queue-id=83');
        $this->info('  php artisan fcm:test --token="YOUR_TOKEN" --title="Custom Title" --body="Custom message"');
        
        return Command::FAILURE;
    }
}
