<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Location;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controller for viewing and managing barber shift schedules in the web UI.
 *
 * Pages:
 *  - index():   staff/manager calendar with filters (all barbers/locations)
 *  - self():    barber’s own calendar (no filters/resources)
 *  - create():  create form for a new shift
 *  - store():   persists a new shift
 *
 * Authorization:
 *  - Uses ShiftPolicy@viewAny/create. Methods will throw
 *    \Illuminate\Auth\Access\AuthorizationException on failure.
 */
class ShiftController extends Controller
{
    /**
     * Show the staff/manager schedules page (with filters/resources).
     *
     * Requires ability: ShiftPolicy@viewAny. Data includes lists of barbers and locations
     * for the filter UI.
     *
     * @return View The schedules.index Blade view.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function index(): View
    {
        $this->authorize('viewAny', Shift::class);

        $barbers = Barber::query()
            ->join('users', 'users.id', '=', 'barbers.user_id')
            ->orderBy('users.name')
            ->get([
                'barbers.id',
                'users.name as name',
            ]);

        $locations = Location::query()
            ->orderBy('name')
            ->get(['id', 'name']);


        $selectedBarberId = request()->integer('barber_id') ?: optional($barbers->first())->id;

        return view('schedules.index', compact('barbers', 'selectedBarberId', 'locations'));
    }

    /**
     * Show the “My Schedule” page for the currently authenticated barber.
     *
     * Uses the same policy gate as index() (ShiftPolicy@viewAny), but the
     * Blade rendered here does not expose filters/resources. Server-side
     * controllers and policies still enforce “self only”.
     *
     * @return View The schedules.self-index Blade view.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function self(): View
    {
        $this->authorize('viewAny', Shift::class);

        return view('schedules.self-index');
    }

    /**
     * Show the create-shift form.
     *
     * Requires ability: ShiftPolicy@create (typically `manage_schedules`).
     * Prefills the time inputs to the next 15-minute slot and default
     * duration of 8 hours, unless `starts_at`/`ends_at` are provided.
     *
     * @param  Request  $request The incoming request (may include starts_at/ends_at).
     * @return View              The schedules.create Blade view with form data.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function create(Request $request): View
    {
        $this->authorize('create', Shift::class);

        $barbers = Barber::query()
            ->join('users', 'users.id', '=', 'barbers.user_id')
            ->orderBy('users.name')
            ->get(['barbers.id', 'users.name as name']);

        $locations = Location::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $tz = config('app.timezone', 'Australia/Perth');
        $now = Carbon::now($tz);
        $base = $now->copy()->minute(intdiv($now->minute, 15) * 15)->second(0);

        $start = $request->filled('starts_at') ? Carbon::parse($request->input('starts_at'), $tz) : $base;
        $end = $request->filled('ends_at') ? Carbon::parse($request->input('ends_at'), $tz) : $start->copy()->addHours(8);

        $start->format('Y-m-d\TH:i');
        $end->format('Y-m-d\TH:i');

        return view('schedules.create', compact('barbers', 'start', 'end', 'locations'));
    }

    /**
     * Persist a newly created shift.
     *
     * Requires ability: ShiftPolicy@create. Validates inputs, normalizes
     * timestamps to 'Y-m-d H:i:s', creates the Shift, and returns either:
     *  - JSON 201 with minimal event data if the request expects JSON, or
     *  - Redirect with a success flash message to the schedules index.
     *
     * @param  Request  $request The incoming request payload.
     * @return JsonResponse|\Illuminate\Http\RedirectResponse
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request)
    {
        $this->authorize('create', Shift::class);

        $validated = $request->validate([
            'barber_id' => ['required','exists:barbers,id'],
            'location_id' => ['required','exists:locations,id'],
            'starts_at' => ['required','date'],
            'ends_at' => ['required','date','after:starts_at'],
            'status' => ['nullable','in:scheduled,completed,cancelled'],
            'note' => ['nullable','string'],
        ]);

        $validated['starts_at'] = Carbon::parse($validated['starts_at'])->format('Y-m-d H:i:s');
        $validated['ends_at'] = Carbon::parse($validated['ends_at'])->format('Y-m-d H:i:s');

        $shift = Shift::query()->create($validated)->load('barber.user');

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $shift->id,
                'title' => $shift->barber?->user?->name ?? 'Shift',
                'start' => optional($shift->starts_at)->toIso8601String(),
                'end' => optional($shift->ends_at)->toIso8601String(),
            ], 201);
        }

        return redirect()->route('schedules.index')->with('success', 'Shift created.');
    }
}
