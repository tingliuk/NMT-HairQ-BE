<?php

namespace App\Livewire;

use App\Services\QueueService;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use App\Models\QueueEntry;

class CustomerQueueStatus extends Component
{
    public QueueEntry $queueEntry;
    public int $position = 0;
    public int $estimatedWait = 0; // in minutes
    public array $barberQueue = []; // store queue entries for this barber

    protected QueueService $queueService;

    protected $listeners = ['queueUpdated' => 'updateQueueStatus'];

    public function mount(int $queueEntryId, QueueService $queueService)
    {
        $this->queueService = $queueService;
        $this->queueEntry = QueueEntry::findOrFail($queueEntryId);
        $this->updateQueueStatus();
    }

    public function updateQueueStatus()
    {
        Log::info("🔄 Livewire updateQueueStatus fired", [
            'queueEntryId' => $this->queueEntry->id,
        ]);

        // Refresh the queue entry
        $this->queueEntry = $this->queueEntry->fresh();

        $barberId = $this->queueEntry->barber_id;

        if (!$barberId) {
            Log::warning("⚠️ No barber assigned to this queue entry", [
                'queueEntryId' => $this->queueEntry->id,
            ]);
            return;
        }

        // Only get entries for this barber
        $entries = $this->queueService->getQueueEntriesByBarber($barberId);
        $this->barberQueue = $entries->toArray();

        // Recalculate position & estimated wait
        $status = $this->queueService->getQueueEntryStatus($this->queueEntry->id);
        $this->position = $status['position'];
        $this->estimatedWait = $status['estimated_wait_time'];
    }

    public function render()
    {
        return view('livewire.customer-queue-status', [
            'position' => $this->position,
            'estimatedWait' => $this->estimatedWait,
            'location' => $this->queueEntry->location,
            'barberQueue' => $this->barberQueue,
            'barberName' => $this->queueEntry->barber->user->name ?? 'Unknown Barber',
        ]);
    }
}
