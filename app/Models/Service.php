<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Service extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'description',
        'duration_minutes',
        'price',
        'status',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'duration_minutes' => 'integer',
    ];

    /**
     * Get the category that owns the service.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the barbers that can perform this service.
     */
    public function barbers(): BelongsToMany
    {
        return $this->belongsToMany(Barber::class, 'barber_service');
    }

    /**
     * Get the locations that offer this service.
     */
    public function locations(): BelongsToMany
    {
        return $this->belongsToMany(Location::class, 'location_service');
    }

    /**
     * Get the formatted price.
     */
    public function getFormattedPriceAttribute(): string
    {
        return '$' . number_format($this->price, 2);
    }
}
