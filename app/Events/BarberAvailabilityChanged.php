<?php

namespace App\Events;

use App\Models\Barber;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BarberAvailabilityChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Barber $barber;
    public string $oldAvailability;
    public string $newAvailability;

    public function __construct(Barber $barber, string $oldAvailability, string $newAvailability)
    {
        $this->barber = $barber;
        $this->oldAvailability = $oldAvailability;
        $this->newAvailability = $newAvailability;
    }

    public function broadcastOn(): array
    {
        return [
            new Channel("location.{$this->barber->location_id}"),
            new Channel("barber.{$this->barber->id}"),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'barber_id' => $this->barber->id,
            'barber_name' => $this->barber->user->name,
            'old_availability' => $this->oldAvailability,
            'new_availability' => $this->newAvailability,
            'location_id' => $this->barber->location_id,
            'changed_at' => now(),
            'is_available' => $this->newAvailability === 'Available',
        ];
    }

    public function broadcastAs(): string
    {
        return 'barber.availability_changed';
    }
}
