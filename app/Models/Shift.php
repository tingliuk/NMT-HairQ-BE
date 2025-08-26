<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
 * @property-read ShiftBreak            $break
 *
 * Query Scopes
 * @method static Builder forBarber     (int $barberId)
 * @method static Builder forLocation   (int $locationId)
 * @method static Builder overlapping   (Carbon $from, Carbon $to)
 * @method static Builder betweenLocal  (Carbon $from, Carbon $to)
 * @method static Builder onLocalDay    (Carbon $day)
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

    protected $table = 'schedules';

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(ShiftBreak::class, 'schedule_id');
    }

    /**
     * Calculates the duration of selected shift in minutes.
     * @return int
     */
    public function getShiftDurationInMinutes(): int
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
     * Returns shifts that starts and ends on selected calendar day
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
        $hoursByDay = $location->opening_hours;
        if (empty($hoursByDay) || ! is_array($hoursByDay)) {
            $hoursByDay = Location::getDefaultOpeningHours();
        }

        $weekStart = $weekStartLocal->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $weekEnd = $weekStart->copy()->addWeek();

        $shifts = static::query()
            ->forBarber($barberId)
            ->forLocation($locationId)
            ->where('starts_at', '<', $weekEnd->toDateTimeString())
            ->where('ends_at', '>', $weekStart->toDateTimeString())
            ->with(['breaks:id,schedule_id,starts_at,ends_at,is_paid'])
            ->get(['id','starts_at','ends_at']);

        if ($shifts->isEmpty()) {
            return 0;
        }

        $total = 0;

        foreach ($shifts as $shift) {
            $sStart = $shift->starts_at->greaterThan($weekStart) ? $shift->starts_at->copy() : $weekStart->copy();
            $sEnd = $shift->ends_at->lessThan($weekEnd) ? $shift->ends_at->copy() : $weekEnd->copy();
            if ($sEnd->lessThanOrEqualTo($sStart)) {
                continue;
            }

            $key = strtolower($sStart->format('l')); // 'monday'..'sunday'
            $hours = $hoursByDay[$key] ?? null;

            if ($hours && empty($hours['closed']) && ! empty($hours['open']) && ! empty($hours['close'])) {
                $open = $sStart->copy()->setTimeFromTimeString($hours['open']);
                $close = $sStart->copy()->setTimeFromTimeString($hours['close']);

                if ($close->gt($open)) {
                    $winStart = $sStart->greaterThan($open) ? $sStart : $open;
                    $winEnd = $sEnd->lessThan($close) ? $sEnd : $close;

                    if ($winEnd->gt($winStart)) {
                        $blockMinutes = $winStart->diffInMinutes($winEnd);

                        $breakMinutes = 0;
                        foreach ($shift->breaks ?? [] as $br) {
                            if ($br->is_paid) {
                                continue;
                            }
                            if ($br->ends_at->gt($winStart) && $br->starts_at->lt($winEnd)) {
                                $bs = $br->starts_at->greaterThan($winStart) ? $br->starts_at : $winStart;
                                $be = $br->ends_at->lessThan($winEnd) ? $br->ends_at : $winEnd;
                                if ($be->gt($bs)) {
                                    $breakMinutes += $bs->diffInMinutes($be);
                                }
                            }
                        }
                        $total += max(0, $blockMinutes - $breakMinutes);
                    }
                }
            }
        }

        return $total;
    }
}
