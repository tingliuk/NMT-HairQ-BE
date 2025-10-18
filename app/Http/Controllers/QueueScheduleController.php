<?php

namespace App\Http\Controllers;

use App\Models\Barber;
// use App\Models\Booking; // removed for queue-only mode
use App\Models\Location;
use App\Models\Service;
use App\Models\QueueEntry;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QueueScheduleController extends Controller
{
    /**
     * Day schedule view (08:00 - 18:00, 10-min slots)
     * Query params: ?location_id=1&date=2025-04-09
     */
    public function index(Request $request): View
    {
        $tz = config('app.timezone', 'Australia/Perth');

        $date = $request->query('date', now($tz)->format('Y-m-d'));
        $day = Carbon::parse($date, $tz)->startOfDay();

        $locationId = $request->integer('location_id') ?: null;
        if (! $locationId) {
            // fallback: pick first active location that accepts walk-ins
            $first = Location::where('status', 'active')->orderBy('name')->first();
            if ($first) {
                // Check if this location accepts walk-ins
                $queueService = app(\App\Services\QueueService::class);
                if (!$queueService->acceptsWalkIns($first->id)) {
                    // If first location doesn't accept walk-ins, find one that does
                    $locations = Location::where('status', 'active')->orderBy('name')->get();
                    foreach ($locations as $location) {
                        if ($queueService->acceptsWalkIns($location->id)) {
                            $first = $location;
                            break;
                        }
                    }
                }
                $locationId = $first ? $first->id : null;
            }
        }

        // working window constants
        $workStart = $day->copy()->setTime(8, 0, 0);  // 08:00
        $workEnd = $day->copy()->setTime(18, 0, 0);   // 18:00
        $slotMinutes = 10;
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
                ->orderBy('id') // Use consistent ordering instead of random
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
        }

        // bookings disabled for queue-only mode
        $bookings = collect();
        $cancelledBookings = collect();
        $bookingBarberIds = collect();
        
        // Get cancelled and no-show entries for the right panel (only for today)
        $cancelledBookings = QueueEntry::query()
            ->where('location_id', $locationId)
            ->whereIn('status', ['cancelled', 'no_show'])
            ->whereDate('created_at', $day->toDateString())
            ->with(['barber.user', 'customer'])
            ->orderBy('cancelled_at', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        // Reorder barbers so those with bookings appear first, then others (noop in queue-only mode)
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
            ->whereIn('status', ['in_progress','completed','cancelled','no_show'])
            ->with('barber', 'customer')
            ->orderBy('barber_id', 'asc')  // ✅ Add this: Group by barber first
            ->orderBy('position', 'asc')   // ✅ Add this: Then by position within each barber
            ->orderBy('created_at', 'asc') // ✅ Add this: Finally by creation time for same position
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
                // mark from sIdx to eIdx as working (inclusive of last slot)
                for ($i = $sIdx; $i <= $eIdx; $i++) {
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
            // compute span properly: number of 10-min slots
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

        // place queue entries — they may not have assigned barber; if assigned, go into that barber column,
        // if not assigned we can try to estimate and put into a "unassigned" column or into the barber with earliest available spot.
        foreach ($queues as $qEntry) {
            $assignedBarberId = $qEntry->barber_id;
            
            // For right panel: show time from in_progress to completed
            if ($qEntry->status === 'in_progress') {
                // Use actual_start_time if available, otherwise current time
                $start = $qEntry->actual_start_time ? Carbon::parse($qEntry->actual_start_time, $tz) : now($tz);
                $end = $start->copy()->addMinutes($qEntry->total_duration ?? $qEntry->getTotalDurationAttribute());
            } elseif (in_array($qEntry->status, ['completed', 'cancelled', 'no_show'])) {
                // For completed/cancelled/no_show: show from actual_start_time to actual_end_time
                $start = $qEntry->actual_start_time ? Carbon::parse($qEntry->actual_start_time, $tz) : Carbon::parse($qEntry->created_at, $tz);
                $end = $qEntry->actual_end_time ? Carbon::parse($qEntry->actual_end_time, $tz) : $start->copy()->addMinutes($qEntry->total_duration ?? $qEntry->getTotalDurationAttribute());
            } else {
                // Fallback for any other status
                $start = Carbon::parse($qEntry->created_at, $tz);
                $end = $start->copy()->addMinutes($qEntry->total_duration ?? $qEntry->getTotalDurationAttribute());
            }
            // Set color based on status
            $statusColors = [
                'in_progress' => 'bg-yellow-500',
                'completed' => 'bg-green-500',
                'cancelled' => 'bg-gray-400',
                'no_show' => 'bg-red-500',
            ];
            
            $meta = [
                'type' => 'queue',
                'title' => $qEntry->customer_name,
                'service_text' => implode(', ', $qEntry->service_names ?? $qEntry->service_names_string ?? []),
                'phone' => $qEntry->customer_phone,
                'status' => $qEntry->status,
                'color' => $statusColors[$qEntry->status] ?? 'bg-blue-200', // Default color for unknown status
            ];
            if ($assignedBarberId && isset($occupancy[$assignedBarberId])) {
                // Place in assigned barber's column
                // ✅ FIX: Check if start time is within working hours, adjust if necessary
                $adjustedStart = $start;
                $adjustedEnd = $end;
                
                // Get barber's working hours for today
                $barberWorkingSlots = [];
                if (isset($workingMask[$assignedBarberId])) {
                    $workingMaskForBarber = $workingMask[$assignedBarberId];
                    for ($i = 0; $i < count($workingMaskForBarber); $i++) {
                        if ($workingMaskForBarber[$i]) {
                            $barberWorkingSlots[] = $i;
                        }
                    }
                }
                
                // If start time falls outside working hours, adjust to first available slot
                $startSlotIndex = $slotIndex($start);
                if (!empty($barberWorkingSlots) && !in_array($startSlotIndex, $barberWorkingSlots)) {
                    // Find the first working slot for this barber (not the last)
                    $firstWorkingSlot = min($barberWorkingSlots);
                    $adjustedStart = $workStart->copy()->addMinutes($firstWorkingSlot * $slotMinutes);
                    $adjustedEnd = $adjustedStart->copy()->addMinutes($qEntry->total_duration ?? 30);
                    
                    // Update meta to indicate this was adjusted
                    $meta['adjusted_for_working_hours'] = true;
                }
                
                $placeEvent($qEntry->id, $assignedBarberId, $adjustedStart, $adjustedEnd, $meta);
            } else {
                // For unassigned entries, find the best available barber
                $placed = false;
                $bestBarber = null;
                $earliestSlot = null;
                
                foreach ($barbers as $b) {
                    if (! isset($workingMask[$b->id])) {
                        continue;
                    }
                    
                    // Find the earliest available slot for this barber
                    $idx = $slotIndex($start);
                    $availableSlot = null;
                    
                    // Look for available slots starting from the estimated start time
                    for ($i = $idx; $i < count($slots); $i++) {
                        if ($workingMask[$b->id][$i] ?? false) {
                            $availableSlot = $i;
                            break;
                        }
                    }
                    
                    if ($availableSlot !== null) {
                        if ($earliestSlot === null || $availableSlot < $earliestSlot) {
                            $earliestSlot = $availableSlot;
                            $bestBarber = $b;
                        }
                    }
                }
                
                if ($bestBarber && $earliestSlot !== null) {
                    // Place in the barber with the earliest available slot
                    $adjustedStart = $slots[$earliestSlot];
                    $adjustedEnd = $adjustedStart->copy()->addMinutes($qEntry->total_duration ?? 30);
                    $placeEvent($qEntry->id, $bestBarber->id, $adjustedStart, $adjustedEnd, $meta + ['unassigned' => true, 'auto_assigned' => true]);
                    $placed = true;
                }
                
                if (! $placed) {
                    // If no barber is available, place in the first barber's column as a fallback
                    $firstBarber = $barbers->first();
                    if ($firstBarber) {
                        $placeEvent($qEntry->id, $firstBarber->id, $start, $end, $meta + ['unassigned' => true, 'fallback' => true]);
                    }
                }
            }
        }

        // Get active queue entries for sidebar (waiting, notified, confirmed, in_progress)
        $activeQueues = QueueEntry::query()
            ->where('location_id', $locationId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->with('barber', 'customer')
            ->orderBy('barber_id', 'asc')
            ->orderBy('position', 'asc')
            ->orderBy('created_at', 'asc')
            ->get();

        // queues grouped for sidebar (only active ones) with proper service data
        $queuesForSidebar = $activeQueues->groupBy('barber_id')->map(function ($barberQueues) {
            return $barberQueues->map(function ($entry) {
                // Ensure services are properly formatted
                if (is_array($entry->services) && !empty($entry->services)) {
                    $services = [];
                    foreach ($entry->services as $service) {
                        if (is_array($service) && isset($service['name'])) {
                            // Service object already properly formatted
                            $services[] = $service;
                        } elseif (is_numeric($service)) {
                            // Service ID provided, fetch full service data
                            $serviceModel = Service::find($service);
                            if ($serviceModel) {
                                $services[] = [
                                    'id' => $serviceModel->id,
                                    'name' => $serviceModel->name,
                                    'duration_minutes' => $serviceModel->duration_minutes,
                                    'price' => $serviceModel->price ?? 0
                                ];
                            }
                        }
                    }
                    $entry->services = $services;
                }
                return $entry;
            })->sortBy(function($entry) {
                // ✅ FIX: Use same ordering logic as scheduler grid
                // Prefer estimated_start_time, fallback to created_at (same as scheduler grid)
                if ($entry->estimated_start_time) {
                    return $entry->estimated_start_time->timestamp;
                }
                return $entry->created_at->timestamp;
            });
        });

        // ✅ Ensure all barbers have entries (even if empty)
        foreach ($barbers as $barber) {
            if (!$queuesForSidebar->has($barber->id)) {
                $queuesForSidebar->put($barber->id, collect());
            }
        }


        $serviceMap = Service::pluck('name', 'id');

        // Calculate per-barber queue statistics (include in_progress)
        $perBarberStats = [];
        foreach ($barbers as $barber) {
            $barberActiveQueues = \App\Models\QueueEntry::where('location_id', $locationId)
                ->where('barber_id', $barber->id)
                ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
                ->get();
            $queueLength = $barberActiveQueues->count();
            
            // Calculate total wait time for this barber's queue
            $waitTime = $barberActiveQueues->sum(function($entry) {
                return $entry->total_duration; // Use accessor method
            });
            
            $perBarberStats[$barber->id] = [
                'barber_id' => $barber->id,
                'barber_name' => $barber->user->name ?? 'Barber',
                'queue_length' => $queueLength,
                'estimated_wait_time' => $waitTime,
            ];
        }

        // Calculate global queue length INCLUDING in_progress (represents people currently being served)
        $globalQueueLength = \App\Models\QueueEntry::where('location_id', $locationId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->count();

        // Estimated wait for next person to join: minimum total remaining time across barbers,
        // including customers currently in progress
        $globalWaitTime = 0;
        if ($barbers->isNotEmpty()) {
            $minWaitTime = PHP_INT_MAX;
            foreach ($barbers as $barber) {
                $barberTotalTime = \App\Models\QueueEntry::where('location_id', $locationId)
                    ->where('barber_id', $barber->id)
                    ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
                    ->get()
                    ->sum(function($entry) { return $entry->total_duration; });

                $minWaitTime = min($minWaitTime, $barberTotalTime);
            }
            $globalWaitTime = $minWaitTime === PHP_INT_MAX ? 0 : $minWaitTime;
        }

        // Handle AJAX requests for schedule grid refresh
        if ($request->ajax()) {
            return view('queue-and-schedule', [
                'date' => $day,
                'location' => Location::find($locationId),
                'barbers' => $barbers,
                'slots' => $slots,
                'occupancy' => $occupancy,
                'workingMask' => $workingMask,
                'slotMinutes' => $slotMinutes,
                'queuesForSidebar' => $queuesForSidebar,
                'perBarberStats' => $perBarberStats,
                'globalQueueLength' => $globalQueueLength,
                'globalWaitTime' => $globalWaitTime,
                'bookings' => $bookings,
                'serviceMap' => $serviceMap,
                'cancelledBookings' => $cancelledBookings,
            ]);
        }

        return view('queue-and-schedule', [
            'date' => $day,
            'location' => Location::find($locationId),
            'barbers' => $barbers,
            'slots' => $slots,
            'occupancy' => $occupancy,
            'workingMask' => $workingMask,
            'slotMinutes' => $slotMinutes,
            'queuesForSidebar' => $queuesForSidebar,
            'perBarberStats' => $perBarberStats,  // ✅ Add this
            'globalQueueLength' => $globalQueueLength,  // ✅ Add this
            'globalWaitTime' => $globalWaitTime,  // ✅ Add this
            'bookings' => $bookings,
            'serviceMap' => $serviceMap,
            'cancelledBookings' => $cancelledBookings,
        ]);
    }
}
