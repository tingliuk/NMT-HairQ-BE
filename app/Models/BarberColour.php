<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model representing a per-barber colour used in the calendar UI.
 *
 * Each record ties a {@see Barber} to a HEX colour string (e.g. "#1F2937").
 *
 * @property int                 $id
 * @property int                 $barber_id
 * @property string              $hex          Uppercase HEX colour (with or without '#')
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 *
 * @property-read \App\Models\Barber $barber
 */
class BarberColour extends Model
{
    /**
     * The underlying table name.
     *
     * @var string
     */
    protected $table = 'barber_colours';

    /**
     * Mass-assignable attributes.
     *
     * @var array<int, string>
     */
    protected $fillable = ['barber_id','hex'];

    /**
     * The barber this colour belongs to.
     *
     * @return BelongsTo<Barber, self>
     */
    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    /**
     * Mutator: normalize stored HEX value to uppercase.
     *
     * Accepts values with or without a leading '#'.
     *
     * @param  string  $value
     * @return void
     */
    public function setHexAttribute($value)
    {
        $this->attributes['hex'] = strtoupper($value);
    }
}
