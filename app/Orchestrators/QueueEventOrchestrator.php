<?php

namespace App\Orchestrators;

use App\Models\QueueEntry;
use App\Services\QueueService;
use App\Services\FcmService;
use App\Jobs\ProcessQueuePosition;
use App\Jobs\SendQueueNotification;
use App\Events\QueueUpdated;
use App\Events\CustomerCalled;
use App\Events\CustomerCancelled;
use App\Events\PositionChanged;

/**
 * QueueEventOrchestrator - Handles events, jobs, and notifications for queue operations
 */
class QueueEventOrchestrator
{
    protected QueueService $queueService;
    protected FcmService $fcmService;

    public function __construct(QueueService $queueService, FcmService $fcmService)
    {
        $this->queueService = $queueService;
        $this->fcmService = $fcmService;
    }


    /**
     * Handle complete customer called workflow.
     */
    public function handleCustomerCalled(QueueEntry $queueEntry): void
    {
        SendQueueNotification::dispatch($queueEntry, 'customer_called');
        
        broadcast(new CustomerCalled($queueEntry));
    }


    /**
     * Handle complete customer cancelled workflow.
     */
    public function handleCustomerCancelled(QueueEntry $queueEntry, string $cancelledBy, ?string $reason = null): void
    {
        ProcessQueuePosition::dispatch($queueEntry->location_id);
        
        SendQueueNotification::dispatch($queueEntry, 'customer_cancelled');
        
        broadcast(new CustomerCancelled($queueEntry, $cancelledBy, $reason));
    }

    /**
     * Handle complete position changed workflow.
     */
    public function handlePositionChanged(QueueEntry $queueEntry, int $oldPosition, int $newPosition): void
    {
       // Only send notification if customer is next in queue 
        if ($newPosition === 1) {
            SendQueueNotification::dispatch($queueEntry, 'position_changed');
        }
        
        broadcast(new PositionChanged($queueEntry, $oldPosition, $newPosition));
    }

    /**
     * Handle location settings update.
     */
    public function handleLocationSettingsUpdated(int $locationId): void
    {
        broadcast(new QueueUpdated($locationId, 'settings_updated'));
    }
}
