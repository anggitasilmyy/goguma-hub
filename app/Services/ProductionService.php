<?php

namespace App\Services;

use App\Models\OrderItem;
use Illuminate\Support\Collection;

/**
 * F3 bagian Angellica — rekap jumlah unit per produk untuk satu batch PO (UC-10).
 */
class ProductionService
{
    /**
     * Menjumlahkan unit per produk dari pesanan berstatus Lunas atau Diproduksi pada satu batch.
     *
     * @return Collection<int, OrderItem> setiap baris berisi product_id, total_qty, dan relasi product
     */
    public function getProductTotals(int $batchId): Collection
    {
        return OrderItem::whereHas('order', function ($query) use ($batchId) {
                $query->where('po_batch_id', $batchId)
                    ->whereIn('status', ['lunas', 'diproduksi']);
            })
            ->selectRaw('product_id, SUM(quantity) as total_qty')
            ->groupBy('product_id')
            ->with('product')
            ->get();
    }
}
