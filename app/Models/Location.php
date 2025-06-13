<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    /** @use HasFactory<\Database\Factories\LocationFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'phone',
        'email',
        'opening_hours',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    public function barbers()
    {
        return $this->users()->where('role', '=', 'barber');
    }

    public function admins()
    {
        return $this->users()->where('role', '=', 'admin');
    }
}
