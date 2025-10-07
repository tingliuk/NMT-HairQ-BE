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

        // Recalculate position & estimated wait
        $status = $this->queueService->getQueueEntryStatus($this->queueEntry->id);

        $this->position = $status['position'];
        $this->estimatedWait = $status['estimated_wait_time'];

        $this->queueEntry = $this->queueEntry->fresh();
    }

    public function render()
    {
        return view('livewire.customer-queue-status', [
            'position' => $this->position,
            'estimatedWait' => $this->estimatedWait,
        ]);
    }
}
