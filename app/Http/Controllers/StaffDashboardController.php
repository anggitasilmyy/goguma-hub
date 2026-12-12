<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PoBatch;
use Illuminate\View\View;

/**
 * Pondasi (Silmy) — ringkasan dashboard Staf.
 */
class StaffDashboardController extends Controller
{
    public function dashboard(): View
    {
        $incomingOrdersCount = Order::whereIn('status', ['menunggu_pembayaran', 'menunggu_verifikasi'])->count();
        $pendingPaymentsCount = Payment::where('status', 'pending')
            ->whereNotNull('proof_image_path')
            ->count();
        $activeBatchesCount = PoBatch::where('status', 'open')->count();
        $inProductionCount = Order::where('status', 'diproduksi')->count();
        $readyForPickupCount = Order::where('status', 'siap')->count();

        $recentOrders = Order::with(['batch', 'payment', 'items.product'])
            ->latest()
            ->limit(10)
            ->get();

        return view('staff.dashboard', [
            'incomingOrdersCount' => $incomingOrdersCount,
            'pendingPaymentsCount' => $pendingPaymentsCount,
            'activeBatchesCount' => $activeBatchesCount,
            'inProductionCount' => $inProductionCount,
            'readyForPickupCount' => $readyForPickupCount,
            'recentOrders' => $recentOrders,
        ]);
    }
}
