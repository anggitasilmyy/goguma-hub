<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PoBatch;
use App\Models\Review;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * F4 Dashboard Penjualan dan Ulasan Pelanggan (Audy) — UC-14 sampai UC-16.
 */
class OwnerController extends Controller
{
    public function dashboard(Request $request): View
    {
        $batchId = $request->filled('batch_id') ? (int) $request->input('batch_id') : null;
        $startDate = $request->filled('start_date') ? Carbon::parse($request->input('start_date'))->startOfDay() : null;
        $endDate = $request->filled('end_date') ? Carbon::parse($request->input('end_date'))->endOfDay() : null;

        $paidStatuses = ['lunas', 'diproduksi', 'siap', 'selesai'];

        $orderQuery = Order::query();
        if ($batchId) {
            $orderQuery->where('po_batch_id', $batchId);
        }
        if ($startDate) {
            $orderQuery->where('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $orderQuery->where('created_at', '<=', $endDate);
        }

        $paidOrdersQuery = (clone $orderQuery)->whereIn('status', $paidStatuses);

        $totalRevenue = (float) (clone $paidOrdersQuery)->sum('total_amount');
        $paidOrdersCount = (int) (clone $paidOrdersQuery)->count();
        $averageOrderValue = $paidOrdersCount > 0 ? round($totalRevenue / $paidOrdersCount, 2) : 0;

        $nonCancelledCount = (int) (clone $orderQuery)->where('status', '!=', 'dibatalkan')->count();
        $conversionRate = $nonCancelledCount > 0
            ? round(($paidOrdersCount / $nonCancelledCount) * 100, 1)
            : 0;

        $totalUnitsSold = (int) OrderItem::whereHas('order', function ($q) use ($batchId, $startDate, $endDate, $paidStatuses) {
            $q->whereIn('status', $paidStatuses);
            if ($batchId) {
                $q->where('po_batch_id', $batchId);
            }
            if ($startDate) {
                $q->where('created_at', '>=', $startDate);
            }
            if ($endDate) {
                $q->where('created_at', '<=', $endDate);
            }
        })->sum('quantity');

        $averageRating = round((float) Review::avg('rating'), 1);

        $activeBatchRemainingQuota = (int) PoBatch::where('status', 'open')->sum('remaining_quota');

        $weeklyRows = (clone $paidOrdersQuery)
            ->selectRaw("YEARWEEK(created_at, 1) as year_week, MIN(DATE(created_at)) as week_start, SUM(total_amount) as revenue")
            ->groupBy('year_week')
            ->orderBy('year_week')
            ->get();

        $weeklyLabels = $weeklyRows->map(fn($r) => 'Minggu ' . Carbon::parse($r->week_start)->translatedFormat('d M'))->values();
        $weeklyRevenues = $weeklyRows->map(fn($r) => (float) $r->revenue)->values();

        $productRows = OrderItem::whereHas('order', function ($q) use ($batchId, $startDate, $endDate, $paidStatuses) {
            $q->whereIn('status', $paidStatuses);
            if ($batchId) {
                $q->where('po_batch_id', $batchId);
            }
            if ($startDate) {
                $q->where('created_at', '>=', $startDate);
            }
            if ($endDate) {
                $q->where('created_at', '<=', $endDate);
            }
        })
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->selectRaw('products.name as product_name, SUM(order_items.quantity) as total_qty')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_qty')
            ->get();

        $productLabels = $productRows->pluck('product_name')->values();
        $productUnits = $productRows->pluck('total_qty')->map(fn($q) => (int) $q)->values();

        return view('owner.dashboard', [
            'batches' => PoBatch::orderByDesc('id')->get(),
            'selectedBatchId' => $batchId,
            'startDate' => $request->input('start_date', ''),
            'endDate' => $request->input('end_date', ''),
            'totalRevenue' => $totalRevenue,
            'totalUnitsSold' => $totalUnitsSold,
            'averageOrderValue' => $averageOrderValue,
            'conversionRate' => $conversionRate,
            'averageRating' => $averageRating,
            'activeBatchRemainingQuota' => $activeBatchRemainingQuota,
            'weeklyLabels' => $weeklyLabels,
            'weeklyRevenues' => $weeklyRevenues,
            'productLabels' => $productLabels,
            'productUnits' => $productUnits,
        ]);
    }

    public function customers(): View
    {
        $customers = Order::where('status', '!=', 'dibatalkan')
            ->selectRaw('whatsapp_number, MAX(customer_name) as customer_name, COUNT(*) as order_count, SUM(total_amount) as total_spent, MAX(created_at) as last_order_at')
            ->groupBy('whatsapp_number')
            ->orderByDesc('total_spent')
            ->get();

        return view('owner.customers', ['customers' => $customers]);
    }

    public function exportSalesCsv(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $query = OrderItem::with(['order.batch', 'product'])
            ->whereHas('order', function ($q) use ($validated) {
                if (!empty($validated['start_date'])) {
                    $q->where('created_at', '>=', Carbon::parse($validated['start_date'])->startOfDay());
                }
                if (!empty($validated['end_date'])) {
                    $q->where('created_at', '<=', Carbon::parse($validated['end_date'])->endOfDay());
                }
            })
            ->latest();

        $filename = 'laporan-penjualan-goguma-hub-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Tanggal',
                'Nomor Pesanan',
                'Batch',
                'Produk',
                'Jumlah',
                'Harga Satuan',
                'Subtotal Item',
                'Status Pesanan',
            ]);

            $query->chunk(200, function ($items) use ($handle) {
                foreach ($items as $item) {
                    fputcsv($handle, [
                        optional($item->order->created_at)->format('Y-m-d H:i'),
                        $item->order->order_number,
                        optional($item->order->batch)->batch_name ?? '-',
                        optional($item->product)->name ?? '-',
                        $item->quantity,
                        $item->unit_price,
                        $item->subtotal,
                        $item->order->status,
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function reviews(Request $request): View
    {
        $ratingFilter = $request->filled('rating') ? (int) $request->input('rating') : null;

        $reviews = Review::with(['order.batch', 'order.items.product'])
            ->when($ratingFilter, fn($q) => $q->where('rating', $ratingFilter))
            ->latest()
            ->get();

        return view('owner.reviews', [
            'reviews' => $reviews,
            'ratingFilter' => $ratingFilter,
        ]);
    }
}