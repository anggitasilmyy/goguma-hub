<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PoBatch;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * F3 bagian Angellica — UC-09 membuka batch dan menetapkan kuota.
 */
class BatchController extends Controller
{
    public function batches(): View
    {
        $batches = PoBatch::withCount('orders')->orderByDesc('id')->get();
        return view('staff.batches', ['batches' => $batches]);
    }

    public function storeBatch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'batch_name' => ['required', 'string', 'max:120'],
            'production_date' => ['required', 'date'],
            'quota' => ['required', 'integer', 'min:1'],
        ]);

        $productionDate = Carbon::parse($validated['production_date'])->startOfDay();
        $orderDeadline = $productionDate->copy()->subDays(2)->setTime(20, 0, 0);

        PoBatch::create([
            'batch_name' => $validated['batch_name'],
            'production_date' => $productionDate->toDateString(),
            'order_deadline' => $orderDeadline,
            'quota' => (int) $validated['quota'],
            'remaining_quota' => (int) $validated['quota'],
            'status' => 'open',
        ]);

        return back()->with('success', 'Batch PO baru berhasil dibuat (batas PO otomatis H-2 pukul 20:00).');
    }

    public function updateBatch(Request $request, PoBatch $batch): RedirectResponse
    {
        $validated = $request->validate([
            'batch_name' => ['required', 'string', 'max:120'],
            'production_date' => ['required', 'date'],
            'quota' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:open,closed,in_production,completed'],
        ]);

        DB::transaction(function () use ($batch, $validated) {
            $lockedBatch = PoBatch::where('id', $batch->id)->lockForUpdate()->firstOrFail();
            $usedQuota = max(0, $lockedBatch->quota - $lockedBatch->remaining_quota);

            if ((int) $validated['quota'] < $usedQuota) {
                throw new Exception("Kuota baru tidak boleh lebih kecil dari kuota yang sudah terpakai ({$usedQuota}).");
            }

            $productionDate = Carbon::parse($validated['production_date'])->startOfDay();
            $orderDeadline = $productionDate->copy()->subDays(2)->setTime(20, 0, 0);

            $lockedBatch->update([
                'batch_name' => $validated['batch_name'],
                'production_date' => $productionDate->toDateString(),
                'order_deadline' => $orderDeadline,
                'quota' => (int) $validated['quota'],
                'remaining_quota' => (int) $validated['quota'] - $usedQuota,
                'status' => $validated['status'],
            ]);
        });

        return back()->with('success', 'Batch PO berhasil diperbarui.');
    }

    public function startBatchProduction(PoBatch $batch): RedirectResponse
    {
        DB::transaction(function () use ($batch) {
            $lockedBatch = PoBatch::where('id', $batch->id)->lockForUpdate()->firstOrFail();

            Order::where('po_batch_id', $lockedBatch->id)
                ->where('status', 'lunas')
                ->update(['status' => 'diproduksi']);

            $lockedBatch->update(['status' => 'in_production']);
        });

        return back()->with('success', "Produksi {$batch->batch_name} dimulai. Semua pesanan berstatus Lunas diubah menjadi Diproduksi.");
    }
}
