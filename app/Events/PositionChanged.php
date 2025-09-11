<?php

namespace App\Events;

use App\Models\QueueEntry;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PositionChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public QueueEntry $queueEntry;
    public int $oldPosition;
    public int $newPosition;

    public function __construct(QueueEntry $queueEntry, int $oldPosition, int $newPosition)
    {
        $this->queueEntry = $queueEntry;
        $this->oldPosition = $oldPosition;
        $this->newPosition = $newPosition;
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
            'old_position' => $this->oldPosition,
            'new_position' => $this->newPosition,
            'estimated_wait_time' => $this->queueEntry->estimated_wait_time,
            'estimated_start_time' => $this->queueEntry->estimated_start_time,
            'current_queue_length' => $this->queueEntry->location->activeQueueEntries()->count(),
            'changed_at' => now(),
        ];
    }

    public function broadcastAs(): string
    {
        return 'position.changed';
    }
}
