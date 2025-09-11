<?php

namespace App\Events;

use App\Models\QueueEntry;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CustomerAdded implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public QueueEntry $queueEntry;

    public function __construct(QueueEntry $queueEntry)
    {
        $this->queueEntry = $queueEntry;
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
            'customer_phone' => $this->queueEntry->customer ? $this->queueEntry->customer->phone : $this->queueEntry->customer_phone,
            'position' => $this->queueEntry->position,
            'estimated_wait_time' => $this->queueEntry->estimated_wait_time,
            'estimated_start_time' => $this->queueEntry->estimated_start_time,
            'service_names' => $this->queueEntry->service_names,
            'service_names_string' => $this->queueEntry->service_names_string,
            'type' => $this->queueEntry->type,
            'current_queue_length' => $this->queueEntry->location->activeQueueEntries()->count(),
            'added_at' => $this->queueEntry->created_at,
        ];
    }

    public function broadcastAs(): string
    {
        return 'customer.added';
    }
}
