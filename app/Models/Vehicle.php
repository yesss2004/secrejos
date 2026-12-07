<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vehicle extends Model
{
    protected $fillable = [
        'user_id',
        'license_plate',
        'vehicle_type',
        'vehicle_brand',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
