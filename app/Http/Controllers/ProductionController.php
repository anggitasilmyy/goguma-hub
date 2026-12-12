<?php

namespace App\Http\Controllers;

use App\Models\PoBatch;
use App\Services\ProductionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * F3 bagian Angellica — UC-10 rekap produksi (jumlah unit per varian) per batch.
 */
class ProductionController extends Controller
{
    public function __construct(private readonly ProductionService $productionService) {}

    public function production(Request $request): View
    {
        $batches = PoBatch::orderByDesc('production_date')->get();
        $selectedBatchId = (int) ($request->input('batch_id') ?: ($batches->first()?->id ?? 0));

        $productTotals = $selectedBatchId > 0
            ? $this->productionService->getProductTotals($selectedBatchId)
            : collect();

        return view('staff.production', [
            'batches' => $batches,
            'selectedBatchId' => $selectedBatchId,
            'productTotals' => $productTotals,
        ]);
    }
}
