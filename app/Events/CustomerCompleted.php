<?php

namespace App\Events;

use App\Models\QueueEntry;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CustomerCompleted implements ShouldBroadcast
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
        $actualDuration = null;
        if ($this->queueEntry->actual_start_time && $this->queueEntry->actual_end_time) {
            $actualDuration = $this->queueEntry->actual_start_time->diffInMinutes($this->queueEntry->actual_end_time);
        }

        return [
            'queue_entry_id' => $this->queueEntry->id,
            'customer_name' => $this->queueEntry->customer ? $this->queueEntry->customer->name : $this->queueEntry->customer_name,
            'barber_name' => $this->queueEntry->barber ? $this->queueEntry->barber->user->name : null,
            'service_names' => $this->queueEntry->service_names,
            'service_names_string' => $this->queueEntry->service_names_string,
            'actual_duration' => $actualDuration,
            'estimated_duration' => $this->queueEntry->total_duration,
            'actual_start_time' => $this->queueEntry->actual_start_time,
            'actual_end_time' => $this->queueEntry->actual_end_time,
            'current_queue_length' => $this->queueEntry->location->activeQueueEntries()->count(),
        ];
    }

    public function broadcastAs(): string
    {
        return 'customer.completed';
    }
}
