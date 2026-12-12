<?php

namespace App\Services;

use App\Models\DeliveryArea;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PoBatch;
use App\Models\Product;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;

class OrderService
{
    /**
     * Membuat pesanan baru dalam transaksi database yang aman terhadap race condition kuota.
     *
     * @param array $data
     * @return array{order: Order, invoice_url: string}
     * @throws Exception
     */
    public function createOrder(array $data): array
    {
        return DB::transaction(function () use ($data) {
            // 1. Kunci baris batch agar pengecekan & pengurangan kuota tidak bentrok
            $batch = PoBatch::where('id', $data['po_batch_id'])
                ->where('status', 'open')
                ->where('order_deadline', '>', now())
                ->lockForUpdate()
                ->first();

            if (!$batch) {
                throw new Exception('Batch PO tidak ditemukan, sudah ditutup, atau melewati batas waktu pemesanan.');
            }

            $totalQty = collect($data['items'])->sum('quantity');
            if ($totalQty <= 0) {
                throw new Exception('Jumlah pesanan minimal 1 item.');
            }

            if ($totalQty > $batch->remaining_quota) {
                throw new Exception("Kuota batch tidak mencukupi. Sisa kuota saat ini: {$batch->remaining_quota} unit.");
            }

            // 2. Hitung ulang subtotal berdasarkan harga asli di database
            $subtotal = 0;
            $preparedItems = [];

            foreach ($data['items'] as $item) {
                $product = Product::where('id', $item['product_id'])
                    ->where('is_active', true)
                    ->first();

                if (!$product) {
                    throw new Exception('Terdapat produk yang tidak aktif atau tidak tersedia.');
                }

                $qty = (int) $item['quantity'];
                $lineSubtotal = (float) $product->price * $qty;
                $subtotal += $lineSubtotal;

                $preparedItems[] = [
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'unit_price' => $product->price,
                    'subtotal' => $lineSubtotal,
                ];
            }

            // 3. Hitung ongkir sesuai metode pengambilan & area (maks 10 km)
            $shippingCost = 0.0;
            $deliveryAreaId = null;

            if ($data['pickup_method'] === 'courier') {
                $area = DeliveryArea::where('id', $data['delivery_area_id'])
                    ->where('is_active', true)
                    ->first();

                if (!$area) {
                    throw new Exception('Area pengiriman tidak valid atau sedang tidak aktif.');
                }

                if ((float) $area->distance_km > 10.0) {
                    throw new Exception('Jarak pengiriman melebihi batas maksimal 10 km.');
                }

                $shippingCost = (float) $area->shipping_cost;
                $deliveryAreaId = $area->id;
            }

            // 4. Generate nomor pesanan otomatis: GH-YYMM-0001
            $prefix = 'GH-' . now()->format('ym') . '-';
            $lastOrder = Order::where('order_number', 'like', $prefix . '%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            $nextNumber = 1;
            if ($lastOrder) {
                $lastSeq = (int) substr($lastOrder->order_number, -4);
                $nextNumber = $lastSeq + 1;
            }

            $orderNumber = $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);

            // 5. Kode unik 3 digit & total tagihan
            $uniqueCode = random_int(100, 999);
            $totalAmount = $subtotal + $shippingCost + $uniqueCode;

            // Batas pembayaran: maksimal 3 jam dari sekarang, namun tidak melewati order_deadline batch
            $orderDeadline = Carbon::parse($batch->order_deadline);
            $paymentDeadline = now()->addHours(3)->lessThan($orderDeadline)
                ? now()->addHours(3)
                : $orderDeadline;

            // Batas pengambilan: H+1 pukul 20:00 dari tanggal produksi
            $pickupDeadline = Carbon::parse($batch->production_date)
                ->addDay()
                ->setTime(20, 0, 0);

            // 6. Simpan order, item pesanan, dan record pembayaran awal
            $order = Order::create([
                'order_number' => $orderNumber,
                'po_batch_id' => $batch->id,
                'delivery_area_id' => $deliveryAreaId,
                'customer_name' => trim($data['customer_name']),
                'whatsapp_number' => $this->normalizeWhatsapp($data['whatsapp_number']),
                'pickup_method' => $data['pickup_method'],
                'shipping_address' => $data['pickup_method'] === 'courier'
                    ? trim((string) ($data['shipping_address'] ?? ''))
                    : null,
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'unique_code' => $uniqueCode,
                'total_amount' => $totalAmount,
                'status' => 'menunggu_pembayaran',
                'payment_deadline' => $paymentDeadline,
                'pickup_deadline' => $pickupDeadline,
                'agreed_terms' => (bool) ($data['agreed_terms'] ?? false),
            ]);

            $order->items()->createMany($preparedItems);

            Payment::create([
                'order_id' => $order->id,
                'status' => 'pending',
            ]);

            // 7. Kurangi sisa kuota batch
            $batch->decrement('remaining_quota', $totalQty);

            // 8. Buat signed URL untuk halaman tagihan pelanggan
            //    (halaman tagihan milik F2; sebelum F2 di-commit, pelanggan kembali ke katalog)
            $invoiceUrl = Route::has('customer.invoice')
                ? URL::signedRoute('customer.invoice', ['order' => $order->order_number])
                : url('/');

            return [
                'order' => $order->fresh(['items.product', 'batch', 'deliveryArea', 'payment']),
                'invoice_url' => $invoiceUrl,
            ];
        });
    }

    /**
     * Membatalkan pesanan secara aman dan mengembalikan kuota ke batch PO.
     *
     * @throws Exception
     */
    public function cancelOrderAndRestoreQuota(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $lockedOrder = Order::where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status === 'dibatalkan') {
                return $lockedOrder;
            }

            if (!$lockedOrder->canTransitionTo('dibatalkan')) {
                throw new Exception("Pesanan dengan status '{$lockedOrder->status}' tidak dapat dibatalkan.");
            }

            $batch = PoBatch::where('id', $lockedOrder->po_batch_id)
                ->lockForUpdate()
                ->firstOrFail();

            $restoredQty = (int) $lockedOrder->items()->sum('quantity');

            $lockedOrder->update(['status' => 'dibatalkan']);

            $newRemaining = min($batch->quota, $batch->remaining_quota + $restoredQty);
            $batch->update(['remaining_quota' => $newRemaining]);

            return $lockedOrder->fresh(['batch', 'items']);
        });
    }

    /**
     * Menormalkan nomor WhatsApp ke format angka internasional Indonesia (62...).
     */
    public function normalizeWhatsapp(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }
}