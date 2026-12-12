<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PoBatch;
use App\Services\OrderService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * F3 bagian Alfarizzi — UC-11 memperbarui status pesanan.
 */
class OrderStatusController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function orders(Request $request): View
    {
        $query = Order::with(['batch', 'payment', 'items.product'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('batch_id')) {
            $query->where('po_batch_id', (int) $request->input('batch_id'));
        }

        return view('staff.orders', [
            'orders' => $query->get(),
            'batches' => PoBatch::orderByDesc('id')->get(),
            'selectedStatus' => $request->input('status', ''),
            'selectedBatch' => $request->input('batch_id', ''),
        ]);
    }

    public function updateOrderStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:menunggu_pembayaran,menunggu_verifikasi,lunas,diproduksi,siap,selesai,tidak_diambil,dibatalkan'],
        ]);

        $targetStatus = $validated['status'];

        try {
            if ($targetStatus === 'dibatalkan') {
                $this->orderService->cancelOrderAndRestoreQuota($order);
            } else {
                DB::transaction(function () use ($order, $targetStatus) {
                    $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

                    if (!$lockedOrder->canTransitionTo($targetStatus)) {
                        throw new Exception("Perubahan status dari '{$lockedOrder->status}' ke '{$targetStatus}' tidak diperbolehkan.");
                    }

                    $lockedOrder->update(['status' => $targetStatus]);
                });
            }

            return back()->with('success', "Status pesanan {$order->order_number} diubah menjadi {$targetStatus}.");
        } catch (Exception $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }
    }
}
