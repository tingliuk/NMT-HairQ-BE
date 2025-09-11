<?php

namespace App\Events;

use App\Models\QueueEntry;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CustomerNotified implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public QueueEntry $queueEntry;

    /**
     * Create a new event instance.
     */
    public function __construct(QueueEntry $queueEntry)
    {
        $this->queueEntry = $queueEntry;
    }

    /**
     * Get the channels the event should broadcast on.
     */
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

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'queue_entry_id' => $this->queueEntry->id,
            'customer_name' => $this->queueEntry->customer ? $this->queueEntry->customer->name : $this->queueEntry->customer_name,
            'service_names' => $this->queueEntry->service_names,
            'service_names_string' => $this->queueEntry->service_names_string,
            'barber_name' => $this->queueEntry->barber ? $this->queueEntry->barber->user->name : null,
            'notified_at' => $this->queueEntry->notified_at,
            'current_queue_length' => $this->queueEntry->location->activeQueueEntries()->count(),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'customer.notified';
    }
}
