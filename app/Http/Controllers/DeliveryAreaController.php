<?php

namespace App\Http\Controllers;

use App\Models\DeliveryArea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * F1 Katalog dan Pre-order Batch (Silmy) — UC-04 kelola area pengiriman dan ongkir.
 */
class DeliveryAreaController extends Controller
{
    public function deliveryAreas(): View
    {
        $areas = DeliveryArea::orderBy('distance_km')->get();
        return view('staff.delivery-areas', ['areas' => $areas]);
    }

    public function storeDeliveryArea(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'area_name' => ['required', 'string', 'max:150'],
            'distance_km' => ['required', 'numeric', 'min:0.1', 'max:10'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'distance_km.max' => 'Jarak pengiriman maksimal 10 km.',
        ]);

        $cost = DeliveryArea::calculateShippingCost((float) $validated['distance_km']);

        DeliveryArea::create([
            'area_name' => $validated['area_name'],
            'distance_km' => $validated['distance_km'],
            'shipping_cost' => $cost,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Area pengiriman & ongkos kirim berhasil disimpan.');
    }

    public function updateDeliveryArea(Request $request, DeliveryArea $area): RedirectResponse
    {
        $validated = $request->validate([
            'area_name' => ['required', 'string', 'max:150'],
            'distance_km' => ['required', 'numeric', 'min:0.1', 'max:10'],
            'is_active' => ['required', 'boolean'],
        ]);

        $area->update([
            'area_name' => $validated['area_name'],
            'distance_km' => $validated['distance_km'],
            'shipping_cost' => DeliveryArea::calculateShippingCost((float) $validated['distance_km']),
            'is_active' => (bool) $validated['is_active'],
        ]);

        return back()->with('success', 'Area pengiriman diperbarui.');
    }
}
