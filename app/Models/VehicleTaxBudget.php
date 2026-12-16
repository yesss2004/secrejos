<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VehicleTaxBudget extends Model
{
    protected $fillable = [
        'vehicle_type',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }
}
