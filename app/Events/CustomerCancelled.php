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
        $channels = [
            new Channel("location.{$this->queueEntry->location_id}"),
        ];

        // Only add customer channel if customer_id exists
        if ($this->queueEntry->customer_id) {
            $channels[] = new Channel("customer.{$this->queueEntry->customer_id}");
        } else {
            $channels[] = new Channel("customer.temp_{$this->queueEntry->id}");
        }
        
        return $channels;
    }

    public function broadcastWith(): array
    {
        return [
            'queue_entry_id' => $this->queueEntry->id,
            'customer_name' => $this->queueEntry->customer ? $this->queueEntry->customer->name : $this->queueEntry->customer_name,
            'service_names' => $this->queueEntry->service_names,
            'service_names_string' => $this->queueEntry->service_names_string,
            'cancelled_by' => $this->cancelledBy,
            'reason' => $this->reason,
            'cancelled_at' => $this->queueEntry->cancelled_at,
            'position' => $this->queueEntry->position,
            'current_queue_length' => $this->queueEntry->location->activeQueueEntries()->count(),
        ];
    }

    public function broadcastAs(): string
    {
        return 'customer.cancelled';
    }
}
