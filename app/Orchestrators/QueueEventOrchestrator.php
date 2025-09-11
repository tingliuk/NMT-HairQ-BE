<?php

namespace App\Orchestrators;

use App\Models\QueueEntry;
use App\Models\Barber;
use App\Models\Location;
use App\Services\QueueService;
use App\Jobs\ProcessQueuePosition;
use App\Events\CustomerAdded;
use App\Events\CustomerNotified;
use App\Events\CustomerConfirmed;
use App\Events\CustomerInProgress;
use App\Events\CustomerCompleted;
use App\Events\CustomerCancelled;
use App\Events\CustomerNoShow;
use App\Events\PositionChanged;
use App\Events\BarberAvailabilityChanged;
use App\Events\QueueStatusUpdated;

/**
 * QueueEventOrchestrator - Handles events, jobs, and notifications for queue operations
 */
class QueueEventOrchestrator
{
    protected QueueService $queueService;

    public function __construct(QueueService $queueService)
    {
        $this->queueService = $queueService;
    }


    /**
     * Handle complete customer added workflow.
     */
    public function handleCustomerAdded(QueueEntry $queueEntry): void
    {
        broadcast(new CustomerAdded($queueEntry));
        broadcast(new QueueStatusUpdated($queueEntry->location));
    }

    /**
     * Handle complete customer notified workflow.
     */
    public function handleCustomerNotified(QueueEntry $queueEntry): void
    {
        broadcast(new CustomerNotified($queueEntry));
    }

    /**
     * Handle complete customer confirmed workflow.
     */
    public function handleCustomerConfirmed(QueueEntry $queueEntry): void
    {
        broadcast(new CustomerConfirmed($queueEntry));
    }

    /**
     * Handle complete customer in progress workflow.
     */
    public function handleCustomerInProgress(QueueEntry $queueEntry): void
    {
        broadcast(new CustomerInProgress($queueEntry));
        broadcast(new QueueStatusUpdated($queueEntry->location));
    }

    /**
     * Handle complete customer completed workflow.
     */
    public function handleCustomerCompleted(QueueEntry $queueEntry): void
    {
        ProcessQueuePosition::dispatch($queueEntry->location_id);
        broadcast(new CustomerCompleted($queueEntry));
        broadcast(new QueueStatusUpdated($queueEntry->location));
    }

    /**
     * Handle complete customer cancelled workflow.
     */
    public function handleCustomerCancelled(QueueEntry $queueEntry, string $cancelledBy, ?string $reason = null): void
    {
        ProcessQueuePosition::dispatch($queueEntry->location_id);
        broadcast(new CustomerCancelled($queueEntry, $cancelledBy, $reason));
        broadcast(new QueueStatusUpdated($queueEntry->location));
    }

    /**
     * Handle complete customer no-show workflow.
     */
    public function handleCustomerNoShow(QueueEntry $queueEntry): void
    {
        ProcessQueuePosition::dispatch($queueEntry->location_id);
        broadcast(new CustomerNoShow($queueEntry));
        broadcast(new QueueStatusUpdated($queueEntry->location));
    }

    /**
     * Handle complete position changed workflow.
     */
    public function handlePositionChanged(QueueEntry $queueEntry, int $oldPosition, int $newPosition): void
    {
        broadcast(new PositionChanged($queueEntry, $oldPosition, $newPosition));
    }

    /**
     * Handle barber availability changed workflow.
     */
    public function handleBarberAvailabilityChanged(Barber $barber, string $oldAvailability, string $newAvailability): void
    {
        broadcast(new BarberAvailabilityChanged($barber, $oldAvailability, $newAvailability));
        broadcast(new QueueStatusUpdated($barber->location));
    }

    /**
     * Handle queue status updated workflow.
     */
    public function handleQueueStatusUpdated(Location $location, array $additionalData = []): void
    {
        broadcast(new QueueStatusUpdated($location, $additionalData));
    }
}
