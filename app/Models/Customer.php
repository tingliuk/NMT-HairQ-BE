<?php

namespace App\Models;

use App\Models\User;

class Customer extends User
{
    public function preferences()
    {
        return $this->hasOne(CustomerPreference::class, 'customer_id');
    }

    public function scopeCustomers($query)
    {
        return $query->where('role', 'customer');
    }
}
