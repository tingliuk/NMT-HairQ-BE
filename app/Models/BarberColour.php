<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarberColour extends Model
{
    protected $table = 'barbers_colours';
    protected $fillable = ['barber_id','hex'];

    public function barber()
    {
        return $this->belongsTo(Barber::class);
    }

    public function setHexAttribute($value)
    {
        $this->attributes['hex'] = strtoupper($value);
    }
}
