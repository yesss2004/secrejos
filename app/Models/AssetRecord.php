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
        'vehicle_brand',
        'item_name',
        'details',
        'liters',
        'unit_price',
        'price',
        'annual_tax',
        'five_year_tax_due_date',
        'five_year_tax_cost',
        'five_year_tax_note',
        'annual_tax_due_date',
        'annual_tax_cost',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'liters' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'price' => 'decimal:2',
            'annual_tax' => 'decimal:2',
            'five_year_tax_due_date' => 'date',
            'five_year_tax_cost' => 'decimal:2',
            'annual_tax_due_date' => 'date',
            'annual_tax_cost' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
