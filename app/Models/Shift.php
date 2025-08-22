<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Shift model
 *
 * Stores barber work shifts as local MySQL DATETIME values
 *
 * Properties
 * @property int                        $id
 * @property int                        $barber_id
 * @property int|null                   $location_id
 * @property Carbon|null                $starts_at
 * @property Carbon|null                $ends_at
 * @property string                     $status
 * @property string|null                $note
 * @property Carbon|null                $created_at
 * @property Carbon|null                $updated_at
 *
 * Relationships
 * @property-read Barber                $barber
 * @property-read Location              $location
 *
 * Query Scopes
 * @method static Builder forBarber     (int $barberId)
 * @method static Builder forLocation   (int $locationId)
 * @method static Builder overlapping   (Carbon $from, Carbon $to)
 * @method static Builder betweenLocal  (Carbon $from, Carbon $to)
 * @method static Builder onLocalDay    (Carbon $day)
 *
 * Helpers
 * @method int getShiftDurationInMinutes()
 * @method static getWeeklyMinutes(int $barberId, int $locationId, Carbon $weekStartLocal)
 */
class Shift extends Model
{
    use HasFactory;

    protected $fillable = [
        'barber_id', 'location_id',
        'starts_at', 'ends_at',
        'status', 'note',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * Calculates the duration of selected shift in minutes.
     * @return int
     */
    public function getDurationOfShiftInMinutes(): int
    {
        if (! $this->starts_at || ! $this->ends_at) {
            return 0;
        }

        return max(0, $this->starts_at->diffInMinutes($this->ends_at));
    }

    /**
     * Filter by selected barber
     * @param Builder $builder
     * @param int $barberId
     * @return Builder
     */
    public function scopeForBarber(Builder $builder, int $barberId): Builder
    {
        return $builder->where('barber_id', $barberId);
    }

    /**
     * Filter by selected Location
     * @param Builder $builder
     * @param int $locationId
     * @return Builder
     */
    public function scopeForLocation(Builder $builder, int $locationId): Builder
    {
        return $builder->where('location_id', $locationId);
    }

    /**
     * Returns shifts that falls inside selected time window
     * @param Builder $builder
     * @param Carbon $from
     * @param Carbon $to
     * @return Builder
     */
    public function scopeOverlapping(Builder $builder, Carbon $from, Carbon $to): Builder
    {
        return $builder
            ->where('starts_at', '<', $to->toDateTimeString())
            ->where('ends_at', '>', $from->toDateTimeString());
    }

    /**
     * Returns shifts whose start_time is within selected time window
     * @param Builder $builder
     * @param Carbon $from
     * @param Carbon $to
     * @return Builder
     */
    public function scopeBetweenLocal(Builder $builder, Carbon $from, Carbon $to): Builder
    {
        return $builder->where('starts_at', '>=', $from->toDateTimeString())
            ->where('starts_at', '<', $to->toDateTimeString());
    }

    /**
     * Returns shifts that starts on selected calendar day
     * @param Builder $builder
     * @param Carbon $day
     * @return Builder
     */
    public function scopeOnLocalDay(Builder $builder, Carbon $day): Builder
    {
        $start = $day->copy()->startOfDay();
        $end = $day->copy()->endOfDay();

        return $builder->where('starts_at', '>=', $start->toDateTimeString())
            ->where('ends_at', '<', $end->toDateTimeString());
    }

    /**
     * Sum of minutes a barber is scheduled WITHIN a location's opening hours
     * for the given local week
     *
     * @param  int      $barberId
     * @param  int      $locationId
     * @param  Carbon   $weekStartLocal
     * @return int
     */
    public static function weeklyMinutesLocal(int $barberId, int $locationId, Carbon $weekStartLocal): int
    {
        $location = Location::findOrFail($locationId);
        $hoursByDay = (array)($location->opening_hours ?? []);

        $weekStart = $weekStartLocal->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $weekEnd = $weekStart->copy()->addWeek()->startOfDay();

        $shifts = static::query()
            ->forBarber($barberId)
            ->forLocation($locationId)
            ->where('starts_at', '<', $weekEnd->toDateTimeString())
            ->where('ends_at', '>', $weekStart->toDateTimeString())
            ->get(['starts_at', 'ends_at']);

        if ($shifts->isEmpty()) {
            return 0;
        }

        $dowToKey = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

        $total = 0;

        foreach ($shifts as $shift) {
            $sStart = $shift->starts_at->greaterThan($weekStart) ? $shift->starts_at->copy() : $weekStart->copy();
            $sEnd = $shift->ends_at->lessThan($weekEnd) ? $shift->ends_at->copy() : $weekEnd->copy();
            if ($sEnd->lessThanOrEqualTo($sStart)) {
                continue;
            }

            $cursor = $sStart->copy()->startOfDay();
            while ($cursor->lt($sEnd)) {
                $key = strtolower($cursor->format('l'));
                $hours = $hoursByDay[$key] ?? null;

                if ($hours && empty($hours['closed']) && ! empty($hours['open']) && ! empty($hours['close'])) {
                    $open = $cursor->copy()->setTimeFromTimeString($hours['open']);
                    $close = $cursor->copy()->setTimeFromTimeString($hours['close']);

                    if ($close->gt($open)) {
                        $winStart = $sStart->greaterThan($open) ? $sStart : $open;
                        $winEnd = $sEnd->lessThan($close)     ? $sEnd   : $close;

                        if ($winEnd->gt($winStart)) {
                            $total += $winStart->diffInMinutes($winEnd);
                        }
                    }
                }
                $cursor->addDay();
            }
        }

        return $total;
    }
}
