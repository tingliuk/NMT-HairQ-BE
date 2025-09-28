<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Location;
use App\Models\Shift;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SchedulesApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Shift::class);

        $q = Shift::query()->with('barber');

        if ($request->user()->cannot('view_staff_schedules')) {
            $me = optional($request->user()->barber)->id;
            abort_unless($me, 403);
            $q->where('barber_id', $me);
        } else {
            if ($request->filled('barber_id')) {
                $q->where('barber_id', $request->integer('barber_id'));
            }
        }

        if ($request->filled('start')) {
            $start = Carbon::parse($request->input('start'))->format('Y-m-d H:i:s');
            $q->where('ends_at', '>', $start);
        }
        if ($request->filled('end')) {
            $end = Carbon::parse($request->input('end'))->format('Y-m-d H:i:s');
            $q->where('starts_at', '<', $end);
        }

        return response()->json(
            $q->get()->map(fn (Shift $s) => [
                'id' => $s->id,
                'title' => $s->barber?->user->name ? ($s->barber->user->name.' shift') : 'Shift',
                'start' => optional($s->starts_at)->toIso8601String(),
                'end' => optional($s->ends_at)->toIso8601String(),
                'extendedProps' => [
                    'status' => $s->status,
                    'note' => $s->note,
                ],
            ])
        );
    }

    public function show(Shift $schedule): JsonResponse
    {
        $this->authorize('view', $schedule);

        $schedule->load(['barber.user', 'location']);

        return response()->json([
            'id' => $schedule->id,
            'barber_id' => $schedule->barber_id,
            'barber_name' => optional($schedule->barber?->user)->name,
            'location_id' => $schedule->location_id,
            'location_name' => optional($schedule->location)->name,
            'starts_at' => optional($schedule->starts_at)?->format('Y-m-d H:i:s'),
            'ends_at' => optional($schedule->ends_at)?->format('Y-m-d H:i:s'),
            'status' => $schedule->status,
            'note' => $schedule->note,
            'created_at' => optional($schedule->created_at)?->toIso8601String(),
            'updated_at' => optional($schedule->updated_at)?->toIso8601String(),
        ]);
    }

    public function edit(Shift $schedule): JsonResponse
    {
        $this->authorize('update', $schedule);

        $schedule->load(['barber.user','location']);

        $barbers = Barber::query()
            ->join('users', 'users.id', '=', 'barbers.user_id')
            ->orderBy('users.name')
            ->get(['barbers.id','users.name as name'])
            ->map(fn ($b) => ['id' => $b->id,'name' => $b->name])->values();

        $locations = Location::query()
            ->orderBy('name')
            ->get(['id','name'])
            ->map(fn ($l) => ['id' => $l->id,'name' => $l->name])->values();

        $allowedStatuses = ['scheduled','completed','cancelled','no_show'];

        return response()->json([
            'schedule' => [
                'id' => $schedule->id,
                'barber_id' => $schedule->barber_id,
                'barber_name' => optional($schedule->barber?->user)->name,
                'location_id' => $schedule->location_id,
                'location_name' => optional($schedule->location)->name,
                'starts_at' => optional($schedule->starts_at)?->format('Y-m-d H:i:s'),
                'ends_at' => optional($schedule->ends_at)?->format('Y-m-d H:i:s'),
                'status' => $schedule->status,
                'note' => $schedule->note,
            ],
            'meta' => [
                'statuses' => $allowedStatuses,
                'barbers' => $barbers,
                'locations' => $locations,
            ],
        ]);
    }

    public function update(Request $request, Shift $schedule): JsonResponse
    {
        $this->authorize('update', $schedule);

        $data = $request->validate([
            'barber_id' => ['sometimes','integer','exists:barbers,id'],
            'location_id' => ['sometimes','integer','exists:locations,id'],
            'starts_at' => ['sometimes','date'],
            'ends_at' => ['sometimes','date','after:starts_at'],
            'status' => ['sometimes','in:scheduled,completed,cancelled,no_show'],
            'note' => ['nullable','string','max:5000'],
        ]);

        if (isset($data['starts_at'])) {
            $data['starts_at'] = \Carbon\Carbon::parse($data['starts_at'])->format('Y-m-d H:i:s');
        }
        if (isset($data['ends_at'])) {
            $data['ends_at'] = Carbon::parse($data['ends_at'])->format('Y-m-d H:i:s');
        }

        $schedule->fill($data)->save();
        $schedule->load(['barber.user','location']);

        return response()->json([
            'id' => $schedule->id,
            'barber_id' => $schedule->barber_id,
            'barber_name' => optional($schedule->barber?->user)->name,
            'location_id' => $schedule->location_id,
            'location_name' => optional($schedule->location)->name,
            'starts_at' => optional($schedule->starts_at)?->format('Y-m-d H:i:s'),
            'ends_at' => optional($schedule->ends_at)?->format('Y-m-d H:i:s'),
            'status' => $schedule->status,
            'note' => $schedule->note,
            'updated_at' => optional($schedule->updated_at)?->toIso8601String(),
        ]);
    }

    public function destroy(Request $request, Shift $schedule)
    {
        $this->authorize('delete', $schedule);

        $schedule->delete();

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true, 'id' => $schedule->id]);
        }

        return redirect()->route('schedule.index')->with('success', 'Shift deleted.');
    }

    public function feed(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Shift::class);

        $query = Shift::query()
            ->leftJoin('barber_colours as bc', 'bc.barber_id', '=', 'schedules.barber_id')
            ->with(['barber.user', 'location'])
            ->select('schedules.*', 'bc.hex as color_hex');

        if ($request->user()->cannot('view_staff_schedules')) {
            $me = optional($request->user()->barber)->id;
            abort_unless($me, 403);
            $query->where('schedules.barber_id', $me);
            if ($request->filled('location_id')) {
                $locId = $request->integer('location_id');
                $belongs = DB::table('location_user')->where('user_id', $request->user()->id)->where('location_id', $locId)->exists();
                if ($belongs) {
                    $query->where('schedules.location_id', $locId);
                }
            }
        } else {
            if ($request->filled('barber_id')) {
                $query->where('schedules.barber_id',   $request->integer('barber_id'));
            }
            if ($request->filled('location_id')) {
                $query->where('schedules.location_id', $request->integer('location_id'));
            }
        }

        if ($request->filled('start')) {
            $query->where('schedules.ends_at', '>', Carbon::parse($request->input('start'))->format('Y-m-d H:i:s'));
        }
        if ($request->filled('end')) {
            $query->where('schedules.starts_at', '<', Carbon::parse($request->input('end'))->format('Y-m-d H:i:s'));
        }

        $events = $query->get()->map(function (Shift $shift) {
            $name = $shift->barber?->user?->name;
            $hex = $shift->color_hex ?? '#1F2937';

            return [
                'id' => $shift->id,
                'title' => $name ? ($name.' shift') : 'Shift',
                'start' => optional($shift->starts_at)->toIso8601String(),
                'end' => optional($shift->ends_at)->toIso8601String(),
                'backgroundColor' => $hex,
                'borderColor' => $hex,
                'textColor' => '#FFFFFF',
                'resourceId' => $shift->barber_id,
                'extendedProps' => [
                    'status' => $shift->status,
                    'note' => $shift->note,
                    'barber_id' => $shift->barber_id,
                    'barber_name' => $shift->barber?->user?->name,
                    'location_id' => $shift->location_id,
                    'location_name' => $shift->location?->name,
                ],
            ];
        });

        return response()->json($events);
    }

    public function barbersForLocation(Request $request, Location $location): JsonResponse
    {
        $user = $request->user();

        $q = Barber::query()
            ->join('users', 'users.id', '=', 'barbers.user_id')
            ->join('location_user as lu', 'lu.user_id', '=', 'users.id')
            ->where('lu.location_id', $location->id);

        if ($user->cannot('view_staff_schedules')) {
            $me = optional($user->barber)->id;
            abort_unless($me, 403);
            $q->where('barbers.id', $me);
        }

        $barbers = $q->orderBy('users.name')
            ->get(['barbers.id as id', 'users.name'])
            ->map(fn ($m) => ['id' => (int)$m->id, 'name' => $m->name])
            ->values();

        return response()->json($barbers);
    }

    public function resourceBarbers(Request $request): JsonResponse
    {
        $user = $request->user();

        $q = DB::table('barbers')
            ->join('users', 'users.id', '=', 'barbers.user_id')
            ->leftJoin('barber_colours as bc', 'bc.barber_id', '=', 'barbers.id');

        if ($request->filled('location_id')) {
            $q->join('location_user as lu', 'lu.user_id', '=', 'users.id')
                ->where('lu.location_id', $request->integer('location_id'));
        } else {
            return response()->json([]);
        }

        if ($user->cannot('view_staff_schedules')) {
            $me = optional($user->barber)->id;
            abort_unless($me, 403);
            $q->where('barbers.id', $me);
        }

        $rows = $q->orderBy('users.name')
            ->select(['barbers.id as id', 'users.name as title', 'bc.hex as hex'])
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'title' => $r->title,
                'eventBackgroundColor' => $r->hex ?? '#1F2937',
                'eventBorderColor' => $r->hex ?? '#1F2937',
                'textColor' => '#FFFFFF',
                'extendedProps' => ['hex' => $r->hex],
            ]);

        return response()->json($rows);
    }
}
