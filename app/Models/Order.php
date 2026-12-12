<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const ALLOWED_TRANSITIONS = [
        'menunggu_pembayaran' => ['menunggu_verifikasi', 'dibatalkan'],
        'menunggu_verifikasi' => ['lunas', 'menunggu_pembayaran', 'dibatalkan'],
        'lunas'               => ['diproduksi'],
        'diproduksi'          => ['siap'],
        'siap'                => ['selesai', 'tidak_diambil'],
        'selesai'             => [],
        'tidak_diambil'       => [],
        'dibatalkan'          => [],
    ];

    protected $fillable = [
        'order_number',
        'po_batch_id',
        'delivery_area_id',
        'customer_name',
        'whatsapp_number',
        'pickup_method',
        'shipping_address',
        'subtotal',
        'shipping_cost',
        'unique_code',
        'total_amount',
        'status',
        'payment_deadline',
        'pickup_deadline',
        'agreed_terms',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'unique_code' => 'integer',
        'total_amount' => 'decimal:2',
        'payment_deadline' => 'datetime',
        'pickup_deadline' => 'datetime',
        'agreed_terms' => 'boolean',
    ];

    public function canTransitionTo(string $newStatus): bool
    {
        return in_array($newStatus, self::ALLOWED_TRANSITIONS[$this->status] ?? [], true);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PoBatch::class, 'po_batch_id');
    }

    public function deliveryArea(): BelongsTo
    {
        return $this->belongsTo(DeliveryArea::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}