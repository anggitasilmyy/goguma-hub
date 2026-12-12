<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * F3 bagian Alfarizzi — UC-12 melacak status pesanan.
 */
class TrackingController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function trackingForm(Request $request): View
    {
        $order = null;

        if ($request->filled('order_number') && $request->filled('whatsapp_number')) {
            $normalizedWa = $this->orderService->normalizeWhatsapp((string) $request->input('whatsapp_number'));
            $orderNum = strtoupper(trim((string) $request->input('order_number')));

            $order = Order::where('order_number', $orderNum)
                ->where('whatsapp_number', $normalizedWa)
                ->with(['items.product', 'batch', 'deliveryArea', 'payment', 'review'])
                ->first();

            if (!$order) {
                session()->flash('tracking_error', 'Nomor pesanan dan nomor WhatsApp tidak cocok atau tidak ditemukan.');
            }
        }

        return view('customer.tracking', [
            'order' => $order,
        ]);
    }
}
