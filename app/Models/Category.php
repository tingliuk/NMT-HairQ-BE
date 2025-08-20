<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'status',
    ];

    // set order by status global scope
    protected static function booted()
    {
        static::addGlobalScope('status_order', function (Builder $builder) {
            $builder->orderByDesc('status')
                    ->orderBy('name', 'asc');
        });
    }

    // Relationships
    public function services()
    {
        return $this->hasMany(Service::class);
    }
}
