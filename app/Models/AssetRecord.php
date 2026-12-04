<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetRecord extends Model
{
    protected $fillable = [
        'user_id',
        'section',
        'category',
        'activity_date',
        'license_plate',
        'vehicle_type',
        'item_name',
        'details',
        'liters',
        'price',
        'annual_tax',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'liters' => 'decimal:2',
            'price' => 'decimal:2',
            'annual_tax' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
