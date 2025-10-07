<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use App\Http\Controllers\CustomerBookingController;

class CustomerBookingFlow extends Component
{
    protected CustomerBookingController $bookingController;

    public int $step = 1;

    public $locations = [];
    public $categories = [];
    public $barbers = [];

    public ?int $locationId = null;
    public ?int $serviceId = null;
    public ?int $barberId = null;

    public ?string $locationName = null;
    public ?string $serviceName = null;
    public ?float $servicePrice = null;
    public ?string $barberName = null;

    public bool $showGuestModal = false;
    public string $guestName = '';
    public string $guestPhone = '';


    public function boot(CustomerBookingController $bookingController)
    {
        // Inject controller via Livewire boot
        $this->bookingController = $bookingController;
    }
    public function mount(): void
    {
        $this->locations = cache()->remember('locations', 60, fn() =>
        Location::select('id', 'name')->orderBy('name')->get()
        );
    }

    public function start(): void
    {
        $this->resetSelections();
        $this->step = 2;
    }

    public function selectLocation(int $locationId): void
    {
        $this->locationId = $locationId;
        $this->locationName = optional(collect($this->locations)->firstWhere('id', $locationId))->name;

        $this->categories = cache()->remember('categories_with_services', 60, fn() =>
        Category::with(['services' => fn($q) => $q->where('status', true)->orderBy('name')])->get()
        );

        $this->serviceId = $this->barberId = null;
        $this->serviceName = $this->barberName = null;
        $this->servicePrice = null;

        $this->step = 3;
    }

    public function selectService(int $serviceId): void
    {
        $this->serviceId = $serviceId;

        $service = collect($this->categories->pluck('services')->flatten())
            ->firstWhere('id', $serviceId)
            ?? Service::select('id','name','price','duration_minutes')->find($serviceId);

        $this->serviceName = $service?->name;
        $this->servicePrice = $service?->price;

        $this->barbers = cache()->remember("location_{$this->locationId}_barbers", 60, fn() =>
        Location::find($this->locationId)
            ->users()->role('barber')->select('users.id','users.name')->orderBy('users.name')->get()
        );

        $this->barberId = null;
        $this->barberName = null;
        $this->step = 4;
    }

    public function selectBarber(int $barberId): void
    {
        $this->barberId = $barberId;

        $barber = collect($this->barbers)->firstWhere('id', $barberId)
            ?? User::select('id','name')->find($barberId);

        $this->barberName = $barber?->name;
        $this->step = 5;
    }

    public function back(): void
    {
        if ($this->step > 1) $this->step--;
    }

    public function joinQueue()
    {
        if (!$this->locationId || !$this->serviceId) {
            session()->flash('error', 'Please choose a location and service first.');
            return null;
        }

        if (auth()->check()) {
            return $this->handleQueue(auth()->id(), auth()->user()?->name, auth()->user()?->phone);
        } else {
            $this->showGuestModal = true;
        }

        return null;
    }

    public function confirmGuestJoin()
    {

        Log::info('confirmGuestJoin triggered', [
            'guestName' => $this->guestName,
            'guestPhone' => $this->guestPhone
        ]);

        $this->validate([
            'guestName' => 'required|string|max:255',
            'guestPhone' => 'required|string|max:50',
        ]);

        return $this->handleQueue(null, $this->guestName, $this->guestPhone);
    }

    protected function handleQueue(?int $customerId, string $customerName, string $customerPhone)
    {
        Log::info('handleQueue called', compact('customerId', 'customerName', 'customerPhone'));
        try {
            $data = [
                'customer_id' => $customerId,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'location_id' => $this->locationId,
                'service_id' => $this->serviceId,
                'barber_id' => $this->barberId,
            ];

            Log::info('Preparing data for CustomerBookingController', [
                'locationId' => $this->locationId,
                'serviceId' => $this->serviceId,
                'barberId' => $this->barberId,
            ]);
            // Use injected controller
            $queueEntry = $this->bookingController->addToQueue($data);

            Log::info('Queue entry created', ['queueEntryId' => $queueEntry->id ?? null]);
            $this->showGuestModal = false;
            session()->flash('success', 'You joined the queue successfully!');

            return redirect()->route('customer-queue-status', ['queueEntryId' => $queueEntry->id]);
        } catch (\Exception $e) {
            Log::error('handleQueue error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            session()->flash('error', $e->getMessage());
            return null;
        }
    }

    private function resetSelections(): void
    {
        $this->locationId = $this->serviceId = $this->barberId = null;
        $this->locationName = $this->serviceName = $this->barberName = null;
        $this->servicePrice = null;
        $this->barbers = [];
    }

    public function render()
    {
        return view('livewire.customer-booking-flow');
    }
}
