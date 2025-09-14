<?php

namespace App\Http\Controllers;

use App\Models\Barber;      // appointment model (or your equivalent)
use App\Models\Booking;
use App\Models\Location;
use App\Models\Service;
use App\Models\QueueEntry;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * Day schedule view (08:00 - 18:00, 15-min slots)
     * Query params: ?location_id=1&date=2025-04-09
     */
    public function index(Request $request): View
    {
        $tz = config('app.timezone', 'Australia/Perth');

        $date = $request->query('date', now($tz)->format('Y-m-d'));
        $day = Carbon::parse($date, $tz)->startOfDay();

        $locationId = $request->integer('location_id') ?: null;
        if (! $locationId) {
            // fallback: pick first active location
            $first = Location::orderBy('name')->first();
            $locationId = $first ? $first->id : null;
        }

        // working window constants
        $workStart = $day->copy()->setTime(8, 0, 0);  // 08:00
        $workEnd = $day->copy()->setTime(18, 0, 0);   // 18:00
        $slotMinutes = 15;
        $totalMinutes = $workStart->diffInMinutes($workEnd);
        $slotsCount = intdiv($totalMinutes, $slotMinutes);

        // get shifts overlapping the day for the location
        // (barbers who are working at this location today)
        $shifts = Shift::query()
            ->where('location_id', $locationId)
            ->where('starts_at', '<', $workEnd->toDateTimeString())
            ->where('ends_at', '>', $workStart->toDateTimeString())
            ->with('barber.user')
            ->get();

        // determine unique barbers (preserve order). If no shifts exist, fallback to 5 barbers at location
        $barberIds = $shifts->pluck('barber_id')->unique()->values()->all();
        if (empty($barberIds)) {
            $fallbackBarbers = Barber::query()
                ->whereHas('user.locations', function ($q) use ($locationId) {
                    $q->where('locations.id', $locationId);
                })
                ->with('user')
                ->inRandomOrder()
                ->take(5)
                ->get();
            $barbers = $fallbackBarbers->keyBy('id');
        } else {
            $barbers = Barber::whereIn('id', $barberIds)
                ->with('user')
                ->get()
                ->keyBy('id');
        }

        // Build barber shifts map (each barber may have one or multiple shifts)
        $barberShiftWindows = [];
        if ($shifts->isNotEmpty()) {
            foreach ($shifts as $shift) {
                $bId = $shift->barber_id;
                $sStart = Carbon::parse($shift->starts_at, $tz);
                $sEnd = Carbon::parse($shift->ends_at, $tz);
                $barberShiftWindows[$bId][] = [
                    'starts_at' => $sStart,
                    'ends_at' => $sEnd,
                ];
            }
        } else {
            // fallback: full-day working hours for displayed barbers
            foreach ($barbers as $b) {
                $barberShiftWindows[$b->id][] = [
                    'starts_at' => $workStart->copy(),
                    'ends_at' => $workEnd->copy(),
                ];
            }
        }

        // Temporary UI requirement: make one barber work only 4 hours today (e.g., 09:00–13:00)
        // Choose the first barber in the list if available
        $firstBarber = $barbers->first();
        if ($firstBarber) {
            $barberShiftWindows[$firstBarber->id] = [[
                'starts_at' => $day->copy()->setTime(9, 0, 0),
                'ends_at' => $day->copy()->setTime(13, 0, 0),
            ]];
        }

        // fetch bookings (appointments) for the location and day
        // You must have a Booking model with at least start_at, end_at, barber_id, customer_name, customer_phone, services info.
        $bookings = Booking::query()
            ->where('location_id', $locationId)
            ->whereDate('scheduled_start_time', $day->toDateString())
            ->where('status', '!=', 'cancelled')
            ->with('barber', 'customer', 'service') // adapt relations if different
            ->get();

        $cancelledBookings = Booking::query()
            ->where('location_id', $locationId)
            ->whereDate('scheduled_start_time', $day->toDateString())
            ->where('status', 'cancelled')
            ->with('barber', 'customer', 'service')
            ->get();

        // Ensure displayed barbers include anyone with a booking today
        $bookingBarberIds = $bookings->pluck('barber_id')->filter()->unique()->values();
        $missingBarberIds = $bookingBarberIds->diff($barbers->keys());
        if ($missingBarberIds->isNotEmpty()) {
            $missingBarbers = Barber::whereIn('id', $missingBarberIds->all())
                ->with('user')
                ->get()
                ->keyBy('id');
            // default working window for these if no shift info
            foreach ($missingBarbers as $mb) {
                $barberShiftWindows[$mb->id][] = [
                    'starts_at' => $workStart->copy(),
                    'ends_at' => $workEnd->copy(),
                ];
            }
            // Put booking barbers first
            $barbers = $missingBarbers->merge($barbers);
        }

        // Reorder barbers so those with bookings appear first, then others
        if ($bookingBarberIds->isNotEmpty()) {
            $barbers = $barbers->sortBy(function ($b) use ($bookingBarberIds) {
                return $bookingBarberIds->contains($b->id) ? 0 : 1;
            });
        }

        // fetch active queue entries for the location and day (walk-ins and appointment entries that are active)
        $queues = QueueEntry::query()
            ->where('location_id', $locationId)
            ->where(function ($q) use ($day) {
                // queue entries that have estimated_start_time on this day or scheduled_time on this day
                $q->whereDate('estimated_start_time', $day->toDateString())
                    ->orWhereDate('scheduled_time', $day->toDateString())
                    ->orWhereDate('created_at', $day->toDateString()); // also include today's walk-ins
            })
            ->whereIn('status', ['waiting','notified','confirmed','in_progress'])
            ->with('barber', 'customer')
            ->get();

        // slots array (time labels)
        $slots = [];
        for ($i = 0; $i < $slotsCount; $i++) {
            $t = $workStart->copy()->addMinutes($i * $slotMinutes);
            $slots[] = $t; // Carbon instance
        }

        // prepare occupancy map: [barberId => array of length slotsCount]
        $occupancy = [];
        foreach ($barbers as $barber) {
            $occupancy[$barber->id] = array_fill(0, $slotsCount, null);
        }

        // helper to compute slot index from Carbon
        $slotIndex = function (Carbon $dt) use ($workStart, $slotMinutes, $slotsCount) {
            $minutes = max(0, $workStart->diffInMinutes($dt, false));
            $index = intdiv($minutes, $slotMinutes);
            // clamp
            if ($index < 0) {
                $index = 0;
            }
            if ($index >= $slotsCount) {
                $index = $slotsCount - 1;
            }

            return $index;
        };

        // mark non-working slots as blocked (so view will render grey)
        $workingMask = []; // [barberId => boolean mask]
        foreach ($barbers as $barber) {
            $mask = array_fill(0, $slotsCount, false);
            foreach ($barberShiftWindows[$barber->id] ?? [] as $w) {
                $sIdx = $slotIndex($w['starts_at']);
                $eIdx = $slotIndex($w['ends_at']);
                // mark from sIdx to eIdx-1 as working
                for ($i = $sIdx; $i < $eIdx; $i++) {
                    if (isset($mask[$i])) {
                        $mask[$i] = true;
                    }
                }
            }
            $workingMask[$barber->id] = $mask;
        }

        // function to place an event (booking or queue) into occupancy
        $placeEvent = function ($eventId, $barberId, Carbon $start, Carbon $end, $meta) use (&$occupancy, $slotIndex, $slotsCount, $slotMinutes, $workStart) {
            if (! isset($occupancy[$barberId])) {
                return;
            }
            $sIdx = $slotIndex($start);
            $eIdx = $slotIndex($end);
            // compute span properly: number of 15-min slots
            $minutes = max(1, round($start->diffInMinutes($end)));
            $span = max(1, (int) ceil($minutes / $slotMinutes));
            // clamp
            if ($sIdx < 0) {
                $sIdx = 0;
            }
            if ($sIdx >= $slotsCount) {
                return;
            }
            $occupancy[$barberId][$sIdx] = array_merge([
                'id' => $eventId,
                'start' => $start,
                'end' => $end,
                'span' => $span,
            ], $meta);
            // mark subsequent slots with placeholder so they are skipped by rendering
            for ($i = 1; $i < $span; $i++) {
                $idx = $sIdx + $i;
                if ($idx >= 0 && $idx < $slotsCount) {
                    $occupancy[$barberId][$idx] = ['continued' => true];
                }
            }
        };

        // place bookings
        foreach ($bookings as $b) {
            // ensure we have barber assigned; if not skip or we could display in unassigned column
            if (! $b->barber_id) {
                continue;
            }
            $start = Carbon::parse($b->scheduled_start_time, $tz);
            $end = Carbon::parse($b->scheduled_end_time, $tz);
            $meta = [
                'type' => 'booking',
                'title' => $b->customer_name ?? ($b->customer->name ?? 'Customer'),
                'customer_id' => $b->customer_id ?? optional($b->customer)->id,
                'service_id' => $b->service_id,
                'phone' => $b->customer_phone ?? ($b->customer->phone ?? ''),
                'status' => $b->status ?? 'pending',
                'color' => match($b->status ?? 'pending') {
                    'pending' => 'bg-yellow-200',
                    'confirmed' => 'bg-blue-500',
                    'in_progress' => 'bg-yellow-500',
                    'completed' => 'bg-green-500',
                    'cancelled' => 'bg-gray-400',
                    'no_show' => 'bg-red-500',
                    default => 'bg-yellow-200',
                },
            ];
            $placeEvent($b->id, $b->barber_id, $start, $end, $meta);
        }

        // place queue entries — they may not have assigned barber; if assigned, go into that barber column,
        // if not assigned we can try to estimate and put into a "unassigned" column or into the barber with earliest available spot.
        foreach ($queues as $qEntry) {
            $assignedBarberId = $qEntry->barber_id;
            // compute estimated start/end times — prefer estimated_start_time, fallback to scheduled_time or created_at
            $start = $qEntry->estimated_start_time ? Carbon::parse($qEntry->estimated_start_time, $tz) :
                ($qEntry->scheduled_time ? Carbon::parse($qEntry->scheduled_time, $tz) : Carbon::parse($qEntry->created_at, $tz));
            $end = $start->copy()->addMinutes($qEntry->total_duration ?? $qEntry->getTotalDurationAttribute());
            $meta = [
                'type' => 'queue',
                'title' => $qEntry->customer_name,
                'service_text' => implode(', ', $qEntry->service_names ?? $qEntry->service_names_string ?? []),
                'phone' => $qEntry->customer_phone,
                'status' => $qEntry->status,
                'color' => 'bg-pink-400', // queue color per UI requirement
            ];
            if ($assignedBarberId && isset($occupancy[$assignedBarberId])) {
                $placeEvent($qEntry->id, $assignedBarberId, $start, $end, $meta);
            } else {
                // if not assigned, attempt to place by barber id derived from service preferences or best fit:
                // simple fallback: place into the barber that has a working mask true at start
                $placed = false;
                foreach ($barbers as $b) {
                    if (! isset($workingMask[$b->id])) {
                        continue;
                    }
                    $idx = $slotIndex($start);
                    if ($workingMask[$b->id][$idx] ?? false) {
                        $placeEvent($qEntry->id, $b->id, $start, $end, $meta + ['unassigned' => true]);
                        $placed = true;

                        break;
                    }
                }
                if (! $placed) {
                    // skip placing visually if no barber available (could render in separate "unassigned" column)
                }
            }
        }

        // queues grouped for sidebar (only active ones)
        $queuesForSidebar = $queues->groupBy(fn ($e) => $e->barber_id ?? 'unassigned');

        $serviceMap = Service::pluck('name', 'id');

        return view('queue-and-schedule', [
            'date' => $day,
            'location' => Location::find($locationId),
            'barbers' => $barbers,
            'slots' => $slots,
            'occupancy' => $occupancy,
            'workingMask' => $workingMask,
            'slotMinutes' => $slotMinutes,
            'queuesForSidebar' => $queuesForSidebar,
            'bookings' => $bookings,
            'serviceMap' => $serviceMap,
            'cancelledBookings' => $cancelledBookings,
        ]);
    }

    public function create(Request $request): View
    {
        $tz = config('app.timezone', 'Australia/Perth');
        $date = $request->query('date', now($tz)->format('Y-m-d'));
        $time = $request->query('time', '09:00');
        $start = \Carbon\Carbon::parse($date.' '.$time, $tz);
        $end = $start->copy()->addMinutes(30);

        $locations = \App\Models\Location::orderBy('name')->get();
        $services = \App\Models\Service::orderBy('name')->get();
        $barbers = \App\Models\Barber::with('user')->get();

        return view('bookings.create', compact('start', 'end', 'locations', 'services', 'barbers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'location_id' => ['required','exists:locations,id'],
            'barber_id' => ['required','exists:barbers,id'],
            'service_id' => ['required','exists:services,id'],
            'customer_name' => ['required','string','max:255'],
            'customer_phone' => ['nullable','string','max:50'],
            'customer_email' => ['nullable','email','max:255'],
            'scheduled_start_time' => ['required','date'],
            'scheduled_end_time' => ['required','date','after:scheduled_start_time'],
            'status' => ['nullable','in:pending,confirmed,in_progress,completed,cancelled,no_show'],
        ]);

        $validated['status'] = $validated['status'] ?? 'pending';

        \App\Models\Booking::create($validated);

        return redirect()->route('queue-and-schedule', [
            'date' => \Carbon\Carbon::parse($validated['scheduled_start_time'])->format('Y-m-d'),
            'location_id' => $validated['location_id'],
        ])->with('success', 'Booking created.');
    }

    public function cancelled(Request $request): View
    {
        $tz = config('app.timezone', 'Australia/Perth');
        $date = \Carbon\Carbon::parse($request->query('date', now($tz)->format('Y-m-d')), $tz)->startOfDay();
        $locationId = $request->integer('location_id');

        $query = \App\Models\Booking::query()
            ->whereDate('scheduled_start_time', $date->toDateString())
            ->where('status', 'cancelled')
            ->with('barber.user', 'service');
        if ($locationId) $query->where('location_id', $locationId);
        $items = $query->orderBy('scheduled_start_time')->get();

        $serviceMap = \App\Models\Service::pluck('name', 'id');

        return view('bookings.cancelled', compact('items', 'date', 'serviceMap'));
    }

    public function cancel(\App\Models\Booking $booking, Request $request)
    {
        $booking->update([
            'status' => 'cancelled',
            'cancelled_by' => auth()->user()?->role ?? 'system',
            'cancellation_reason' => $request->input('reason'),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Booking cancelled');
    }
}
