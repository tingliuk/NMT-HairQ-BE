<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SchedulesApiController extends Controller
{
    public function index(Request $request)
    {
        $q = Shift::query()->with('barber');

        if ($request->filled('barber_id')) {
            $q->where('barber_id', $request->integer('barber_id'));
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
}
