<?php

namespace App\Livewire;

use App\Models\Category;
use Livewire\Component;
use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use App\Models\QueueEntry;
use App\Events\CustomerAdded;
use Illuminate\Support\Facades\DB;

class CustomerBookingFlow extends Component
{
    // Steps: 1=Start, 2=Location, 3=Service, 4=Barber, 5=Review
    public int $step = 1;

    // Lists
    public $locations = [];
    public $services  = [];
    public $categories = [];
    public $barbers   = [];

    // Selections (ids)
    public ?int $locationId = null;
    public ?int $serviceId  = null;
    public ?int $barberId   = null;

    // Summary labels
    public ?string $locationName = null;
    public ?string $serviceName  = null;
    public ?float $servicePrice  = null;
    public ?string $barberName   = null;

    // Guests details
    public bool $showGuestModal = false;
    public string $guestName = '';
    public string $guestPhone = '';

    public function mount(): void
    {
        // Load locations up front (name + id only is enough)
        $this->locations = Location::select('id','name')
            ->orderBy('name')
            ->get();
    }

    public function start(): void
    {
        $this->resetSelections();
        $this->step = 2; // go to Location
    }

    public function selectLocation(int $locationId): void
    {
        $this->locationId   = $locationId;
        $this->locationName = optional(collect($this->locations)->firstWhere('id', $locationId))->name;

        // Load categories with their active services
        $this->categories = Category::with(['services' => function($query) {
            $query->where('status', true)
                ->orderBy('name');
        }])->get();

        // Clear downstream choices
        $this->serviceId = $this->barberId = null;
        $this->serviceName = $this->barberName = null;
        $this->servicePrice = null;

        $this->step = 3;
    }

    public function selectService(int $serviceId): void
    {
        $this->serviceId = $serviceId;

        $service = collect($this->services)->firstWhere('id', $serviceId)
            ?? Service::select('id','name','price')->find($serviceId);

        $this->serviceName = $service?->name;
        $this->servicePrice = $service?->price;

        // Load barbers for this location (barbers are Users with role 'barber')
        $this->barbers = Location::findOrFail($this->locationId)
            ->users()
            ->role('barber')
            ->select('users.id','users.name')
            ->orderBy('users.name')
            ->get();

        $this->barberId = null;
        $this->barberName = null;

        $this->step = 4;
    }

    public function selectBarber(int $barberId): void
    {
        $this->barberId = $barberId;

        $barberUser = collect($this->barbers)->firstWhere('id', $barberId)
            ?? User::select('id','name')->find($barberId);

        $this->barberName = $barberUser?->name;
        $this->step = 5; // Review
    }

    public function back(): void
    {
        if ($this->step > 1) $this->step--;
    }

    public function joinQueue(): void
    {
        if (auth()->check()) {
            try {
                // require selections
                if (!$this->locationId || !$this->serviceId) {
                    session()->flash('error', 'Please choose a location and service first.');
                    return;
                }

                // load service data
                $service = Service::select('id', 'name', 'duration_minutes', 'price')->findOrFail($this->serviceId);

                $servicesArray = [[
                    'service_id' => $service->id,
                    'name' => $service->name,
                    'duration_minutes' => $service->duration_minutes,
                    'price' => $service->price,
                ]];

                DB::beginTransaction();

                // position = max(current active positions) + 1
                $position = QueueEntry::where('location_id', $this->locationId)
                    ->whereIn('status', ['waiting','notified','confirmed','in_progress'])
                    ->max('position') ?? 0;
                $position++;

                $entry = QueueEntry::create([
                    'location_id' => $this->locationId,
                    'customer_id' => auth()->id(),
                    'barber_id' => $this->barberId,
                    'services' => $servicesArray,
                    'customer_name' => auth()->user()?->name,
                    'customer_phone' => auth()->user()?->phone,
                    'type' => 'walk_in',
                    'status' => 'waiting',
                    'position' => $position,
                ]);

                DB::commit();

                // Broadcast to location + (customer) channels
                event(new CustomerAdded($entry));

                session()->flash('success', 'You joined the queue successfully!');
                $this->resetSelections();
                $this->step = 1;

            } catch (\Exception $e) {
                DB::rollBack();
                session()->flash('error', 'Failed to join queue: ' . $e->getMessage());
            }

            session()->flash('success', 'You joined the queue successfully!');
            $this->resetSelections();
            $this->step = 1;
        } else {
            // open modal for guest info
            $this->showGuestModal = true;
        }
    }

    public function confirmGuestJoin(): void
    {
        $this->validate([
            'guestName'  => ['required', 'string', 'min:2', 'max:50'],
            'guestPhone' => ['required', 'string', 'min:7', 'max:15', 'regex:/^\+?[0-9\s\-\(\)]+$/'],
        ], [
            'guestName.required' => 'Please enter your name.',
            'guestName.min'      => 'Your name seems too short.',
            'guestName.max'      => 'Your name is too long, please shorten it.',
            'guestPhone.required'=> 'We need your phone number to confirm your spot.',
            'guestPhone.min'     => 'That phone number seems too short.',
            'guestPhone.max'     => 'That phone number seems too long.',
            'guestPhone.regex'   => 'Please enter a valid phone number (numbers, +, -, or brackets).',
        ]);

        try {
            $service = Service::select('id','name','duration_minutes','price')->findOrFail($this->serviceId);

            $servicesArray = [[
                'service_id' => $service->id,
                'name' => $service->name,
                'duration_minutes' => $service->duration_minutes,
                'price' => $service->price,
            ]];

            DB::beginTransaction();

            $position = QueueEntry::where('location_id', $this->locationId)
                ->whereIn('status', ['waiting','notified','confirmed','in_progress'])
                ->max('position') ?? 0;
            $position++;

            $entry = QueueEntry::create([
                'location_id' => $this->locationId,
                'customer_id' => null,
                'barber_id' => $this->barberId,
                'services' => $servicesArray,
                'customer_name' => $this->guestName,
                'customer_phone' => $this->guestPhone,
                'type' => 'walk_in',
                'status' => 'waiting',
                'position' => $position,
            ]);

            DB::commit();

            event(new CustomerAdded($entry));

            $this->showGuestModal = false;
            session()->flash('success', 'You joined the queue successfully as guest!');
            $this->resetSelections();
            $this->step = 1;

        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Failed to join queue: ' . $e->getMessage());
        }

        $this->showGuestModal = false;
        session()->flash('success', 'You joined the queue successfully as guest!');
        $this->resetSelections();
        $this->step = 1;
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
