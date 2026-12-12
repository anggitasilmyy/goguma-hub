<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryArea extends Model
{
    protected $fillable = [
        'area_name',
        'distance_km',
        'shipping_cost',
        'is_active',
    ];

    protected $casts = [
        'distance_km' => 'decimal:1',
        'shipping_cost' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public static function calculateShippingCost(float $distanceKm): float
    {
        if ($distanceKm > 10) {
            throw new \InvalidArgumentException('Jarak pengiriman maksimal 10 km.');
        }

        if ($distanceKm <= 3) {
            return 5000;
        }

        $extraKm = ceil($distanceKm - 3);
        return 5000 + ($extraKm * 2000);
    }
}