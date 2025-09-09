<?php

namespace App\Events;

use App\Models\QueueEntry;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CustomerCancelled implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public QueueEntry $queueEntry;
    public string $cancelledBy;
    public ?string $reason;

    public function __construct(QueueEntry $queueEntry, string $cancelledBy, ?string $reason = null)
    {
        $this->queueEntry = $queueEntry;
        $this->cancelledBy = $cancelledBy;
        $this->reason = $reason;
    }

    public function broadcastOn(): array
    {
        return [
            new Channel("location.{$this->queueEntry->location_id}"),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'queue_entry_id' => $this->queueEntry->id,
            'customer_name' => $this->queueEntry->customer_name,
            'service_names' => $this->queueEntry->service_names,
            'service_names_string' => $this->queueEntry->service_names_string,
            'cancelled_by' => $this->cancelledBy,
            'reason' => $this->reason,
            'cancelled_at' => $this->queueEntry->cancelled_at,
            'position' => $this->queueEntry->position,
        ];
    }

    public function broadcastAs(): string
    {
        return 'customer.cancelled';
    }
}
