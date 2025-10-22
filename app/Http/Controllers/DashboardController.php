<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\QueueEntry;
use IcehouseVentures\LaravelChartjs\Builder;
use IcehouseVentures\LaravelChartjs\Facades\Chartjs;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display dashboard page.
     *
     * @param Request $request
     * @return View
     */
    public function index(Request $request): View
    {
        // Validate request
        $validated = $request->validate([
            'dashboard_location_select' => ['nullable', 'string'],
        ]);

        // Load all locations
        $locations = Location::all();

        // On initial load, no location is selected so the first location in the queue is used.
        $selected_location = $validated['dashboard_location_select'] ?? '';
        if (empty($selected_location)) {
            $selected_location = QueueEntry::first()->location_id;
        }

        // Get queue from selected_location
        $queue = QueueEntry::where('location_id', $selected_location)->get();

        // Load bookings
        $bookings = $queue->where('type', 'appointment');
        $bookings_data = [
            'total' => $bookings->count(),
            'completed' => $bookings->where('status', 'completed')->count(),
            'cancelled' => $bookings->where('status', 'cancelled')->count(),
            'no_show' => $bookings->where('status', 'no-show')->count(),
        ];

        // Load walk-ins
        $walk_ins = $queue->where('type', 'walk-in');
        $walk_in_data = [
            'total' => $walk_ins->count(),
            'completed' => $walk_ins->where('status', 'completed')->count(),
            'cancelled' => $walk_ins->where('status', 'cancelled')->count(),
            'no_show' => $walk_ins->where('status', 'no-show')->count(),
        ];

        // TODO: Staff rostered

        // AVERAGE WAIT TIME
        $avg_wait_time = $this->calculateAvgWaitTime($queue);

        // PEAK QUEUE TIMES
        $peak_times = $this->calculatePeakTimes($selected_location);

        // Generate chart
        $chart = $this->generateQueueChart($queue) ?? '';

        return view(
            'dashboard',
            compact(
                'queue',
                'locations',
                'walk_in_data',
                'selected_location',
                'bookings_data',
                'chart',
                'avg_wait_time',
                'peak_times',
            )
        );
    }

    /**
     * Generate chart for queue length.
     *
     * @param Collection $queue
     * @return Builder|null
     */
    // TODO: Integrate with historical queue data?
    private function generateQueueChart(Collection $queue): Builder | null
    {
        // Returns full name of the day
        $day = $queue->first() ? $queue->first()->created_at->format('l') : null;

        if ($day === null) {
            return null;
        }

        $chart_data = [];
        $chart_colors = [];
        $chart_labels = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

        foreach ($chart_labels as $label) {
            if ($day === $label) {
                $chart_data[] = count($queue);
                $chart_colors[] = 'rgba(54, 162, 235, 1)';
            } else {
                $chart_data[] = rand(10, 30);
                $chart_colors[] = 'rgba(200, 200, 200, 0.3)';
            }
        }

        // Charts
        return Chartjs::build()
            ->name('barChartTest')
            ->type('bar')
            ->size(['width' => 900, 'height' => 400])
            ->labels($chart_labels)
            ->datasets([
                [
                    "label" => "Queue Length",
                    'backgroundColor' => $chart_colors,
                    'data' => $chart_data,
                ],
            ])
            ->options([
                "scales" => [
                    "y" => [
                        "beginAtZero" => true,
                    ],
                ],
            ]);
    }

    /**
     * Calculates the average wait time for the queue.
     *
     * @param Collection $queue
     * @return String|null
     */
    private function calculateAvgWaitTime(Collection $queue): String | null
    {
        // AVERAGE WAIT TIME
        // Queue is dynamic, hence it would be good for the queue to fetch new data when a new user joins the queue without
        // manually refreshing their browser.

        // Get total wait time of all customers.
        $total_wait_time = 0;
        foreach ($queue as $entry) {
            $total_wait_time += $entry->estimated_wait_time;
        }

        // Get total customers currently in the queue.
        $customers_in_queue = $queue->where('status', 'waiting')->count();

        if ($customers_in_queue === 0) {
            return null;
        }

        $avg_wait_time = $total_wait_time / $customers_in_queue;
        $hours = $avg_wait_time > 60 ? intdiv($avg_wait_time, 60) : 0;
        $minutes = $avg_wait_time > 60 ? $avg_wait_time % 60 : $avg_wait_time;

        Log::info("Total wait time: $total_wait_time");
        Log::info("Avg wait time: $avg_wait_time");
        Log::info("Total customers in queue: $customers_in_queue");

        return ($hours > 0 ? $hours . 'h' : '') . $minutes . 'm';
    }

    /**
     * Calculate the queue peak times.
     *
     * @param int $location_id
     * @return String|null
     */
    private function calculatePeakTimes(int $location_id): String | null
    {
        // Calculates peak queue times at a specific location.
        $peak_times = QueueEntry::select(
            DB::raw('HOUR(created_at) as hour'),
            DB::raw('COUNT(*) as queue_count')
        )
            ->where('location_id', $location_id)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->groupBy('hour')
            ->orderBy('queue_count', 'desc')
            ->get();

        if (count($peak_times) === 0) {
            return null;
        }

        $queue_max_count = 0;

        $peak_times_hours = [];

        foreach ($peak_times as $time) {
            if ($time['queue_count'] >= $queue_max_count) {
                $queue_max_count = $time['queue_count'];
                $peak_times_hours[] = $time['hour'];
            }
        }

        Log::info("Peak times for this location: ", $peak_times_hours);

        if (count($peak_times_hours) > 1) {
            $start_peak_time_hour = $peak_times_hours[count($peak_times_hours) - 1];
            $start_peak_time_hour_string = $start_peak_time_hour >= 12 ? ($start_peak_time_hour - 12) . 'pm' : $start_peak_time_hour . 'am';

            $end_peak_time_hour = $peak_times_hours[0];
            $end_peak_time_hour_string = $end_peak_time_hour >= 12 ? ($end_peak_time_hour - 12) . 'pm' : $end_peak_time_hour . 'am';

            return $start_peak_time_hour_string . '-' . $end_peak_time_hour_string;
        } else {
            $start_peak_time_hour = $peak_times_hours[0];

            return $start_peak_time_hour >= 12 ? ($start_peak_time_hour - 12) . 'pm' : $start_peak_time_hour . 'am';
        }
    }
}
