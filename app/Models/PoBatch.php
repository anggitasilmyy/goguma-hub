<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PoBatch extends Model
{
    protected $fillable = [
        'batch_name',
        'production_date',
        'order_deadline',
        'quota',
        'remaining_quota',
        'status',
    ];

    protected $casts = [
        'production_date' => 'date',
        'order_deadline' => 'datetime',
        'quota' => 'integer',
        'remaining_quota' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (PoBatch $batch) {
            if ($batch->production_date && !$batch->order_deadline) {
                // Otomatis H-2 pukul 20:00 sebelum tanggal produksi
                $batch->order_deadline = Carbon::parse($batch->production_date)
                    ->subDays(2)
                    ->setTime(20, 0, 0);
            }

            if (is_null($batch->remaining_quota) && !is_null($batch->quota)) {
                $batch->remaining_quota = $batch->quota;
            }
        });
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}