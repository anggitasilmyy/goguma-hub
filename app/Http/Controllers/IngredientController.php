<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\PoBatch;
use App\Models\Product;
use App\Models\ProductRecipe;
use App\Services\ShoppingListService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * F3 bagian Alfarizzi — UC-10 bahan baku, stok, resep, dan daftar belanja per batch.
 */
class IngredientController extends Controller
{
    public function __construct(private readonly ShoppingListService $shoppingListService) {}

    public function index(Request $request): View
    {
        $batches = PoBatch::orderByDesc('production_date')->get();
        $selectedBatchId = (int) ($request->input('batch_id') ?: ($batches->first()?->id ?? 0));

        return view('staff.ingredients', [
            'batches' => $batches,
            'selectedBatchId' => $selectedBatchId,
            'shoppingList' => $selectedBatchId > 0 ? $this->shoppingListService->forBatch($selectedBatchId) : collect(),
            'ingredients' => Ingredient::orderBy('name')->get(),
            'products' => Product::orderBy('name')->get(),
            'recipes' => ProductRecipe::with(['product', 'ingredient'])->get(),
        ]);
    }

    public function storeIngredient(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'unit' => ['required', 'string', 'max:30'],
            'stock_quantity' => ['required', 'numeric', 'min:0'],
        ]);

        Ingredient::create($validated);
        return back()->with('success', 'Bahan baku berhasil ditambahkan.');
    }

    public function updateIngredientStock(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $validated = $request->validate([
            'stock_quantity' => ['required', 'numeric', 'min:0'],
        ]);

        $ingredient->update(['stock_quantity' => $validated['stock_quantity']]);
        return back()->with('success', "Stok {$ingredient->name} diperbarui.");
    }

    public function storeRecipe(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'ingredient_id' => ['required', 'integer', 'exists:ingredients,id'],
            'quantity_needed' => ['required', 'numeric', 'min:0.01'],
        ]);

        ProductRecipe::updateOrCreate(
            [
                'product_id' => $validated['product_id'],
                'ingredient_id' => $validated['ingredient_id'],
            ],
            [
                'quantity_needed' => $validated['quantity_needed'],
            ]
        );

        return back()->with('success', 'Resep produk berhasil disimpan.');
    }
}
