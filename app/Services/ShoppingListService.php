<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\ProductRecipe;
use Illuminate\Support\Collection;

/**
 * F3 bagian Alfarizzi — kebutuhan bahan dan daftar belanja untuk satu batch PO (UC-10).
 * Memakai rekap unit dari ProductionService (bagian Angellica).
 */
class ShoppingListService
{
    public function __construct(private readonly ProductionService $productionService) {}

    /**
     * Kebutuhan bahan = unit per produk × resep per unit, lalu dibandingkan dengan stok.
     *
     * @return Collection<int, array{ingredient_id:int, ingredient_name:string, unit:string, total_needed:float, current_stock:float, to_buy:float}>
     */
    public function forBatch(int $batchId): Collection
    {
        $productTotals = $this->productionService->getProductTotals($batchId);
        $ingredientNeeds = [];

        foreach ($productTotals as $row) {
            $recipes = ProductRecipe::where('product_id', $row->product_id)->get();

            foreach ($recipes as $recipe) {
                $ingredientId = $recipe->ingredient_id;
                $needed = (float) $recipe->quantity_needed * (int) $row->total_qty;
                $ingredientNeeds[$ingredientId] = ($ingredientNeeds[$ingredientId] ?? 0.0) + $needed;
            }
        }

        if (empty($ingredientNeeds)) {
            return collect();
        }

        return Ingredient::whereIn('id', array_keys($ingredientNeeds))
            ->orderBy('name')
            ->get()
            ->map(function (Ingredient $ingredient) use ($ingredientNeeds) {
                $totalNeeded = round((float) $ingredientNeeds[$ingredient->id], 2);
                $currentStock = round((float) $ingredient->stock_quantity, 2);
                $toBuy = round(max(0.0, $totalNeeded - $currentStock), 2);

                return [
                    'ingredient_id' => $ingredient->id,
                    'ingredient_name' => $ingredient->name,
                    'unit' => $ingredient->unit,
                    'total_needed' => $totalNeeded,
                    'current_stock' => $currentStock,
                    'to_buy' => $toBuy,
                ];
            });
    }
}
