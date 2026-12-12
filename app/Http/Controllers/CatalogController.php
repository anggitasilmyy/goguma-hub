<?php

namespace App\Http\Controllers;

use App\Models\DeliveryArea;
use App\Models\PoBatch;
use App\Models\Product;
use App\Services\OrderService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * F1 Katalog dan Pre-order Batch (Silmy) — UC-01 sampai UC-03.
 */
class CatalogController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(Request $request): View
    {
        $products = Product::where('is_active', true)
            ->orderBy('name')
            ->get();

        $activeBatches = PoBatch::where('status', 'open')
            ->where('order_deadline', '>', now())
            ->where('remaining_quota', '>', 0)
            ->orderBy('production_date')
            ->get();

        $cart = $this->getCart($request);
        $cartBatch = !empty($cart['batch_id'])
            ? PoBatch::find($cart['batch_id'])
            : null;

        return view('customer.catalog', [
            'products' => $products,
            'activeBatches' => $activeBatches,
            'cart' => $cart,
            'cartBatch' => $cartBatch,
        ]);
    }

    public function showProduct(Request $request, string $slug): View
    {
        $product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $activeBatches = PoBatch::where('status', 'open')
            ->where('order_deadline', '>', now())
            ->where('remaining_quota', '>', 0)
            ->orderBy('production_date')
            ->get();

        return view('customer.product-detail', [
            'product' => $product,
            'activeBatches' => $activeBatches,
            'cart' => $this->getCart($request),
        ]);
    }

    public function addToCart(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'po_batch_id' => ['required', 'integer', 'exists:po_batches,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $batch = PoBatch::where('id', $validated['po_batch_id'])
            ->where('status', 'open')
            ->where('order_deadline', '>', now())
            ->first();

        if (!$batch) {
            return back()->withErrors(['cart' => 'Batch PO tidak aktif atau sudah melewati batas waktu.']);
        }

        $product = Product::where('id', $validated['product_id'])
            ->where('is_active', true)
            ->first();

        if (!$product) {
            return back()->withErrors(['cart' => 'Produk tidak aktif.']);
        }

        $cart = $this->getCart($request);

        if (!empty($cart['batch_id']) && (int) $cart['batch_id'] !== (int) $batch->id) {
            $cart = [
                'batch_id' => $batch->id,
                'items' => [],
            ];
        }

        $cart['batch_id'] = $batch->id;
        $productKey = (string) $product->id;
        $currentQty = (int) ($cart['items'][$productKey]['quantity'] ?? 0);
        $newQty = $currentQty + (int) $validated['quantity'];

        $totalCartQty = collect($cart['items'])
            ->except($productKey)
            ->sum('quantity') + $newQty;

        if ($totalCartQty > $batch->remaining_quota) {
            return back()->withErrors([
                'cart' => "Total jumlah di keranjang ({$totalCartQty}) melebihi sisa kuota {$batch->batch_name} ({$batch->remaining_quota} unit).",
            ]);
        }

        $cart['items'][$productKey] = [
            'product_id' => $product->id,
            'name' => $product->name,
            'price' => (float) $product->price,
            'quantity' => $newQty,
        ];

        $request->session()->put('goguma_cart', $cart);

        return back()->with('success', "{$product->name} ditambahkan ke keranjang ({$batch->batch_name}).");
    }

    public function removeCartItem(Request $request, int $productId): RedirectResponse
    {
        $cart = $this->getCart($request);
        unset($cart['items'][(string) $productId]);

        if (empty($cart['items'])) {
            $request->session()->forget('goguma_cart');
        } else {
            $request->session()->put('goguma_cart', $cart);
        }

        return back()->with('success', 'Item dihapus dari keranjang.');
    }

    public function checkoutForm(Request $request): View|RedirectResponse
    {
        $cart = $this->getCart($request);
        if (empty($cart['batch_id']) || empty($cart['items'])) {
            return redirect()->route('customer.catalog')
                ->withErrors(['cart' => 'Keranjang masih kosong. Pilih batch dan produk terlebih dahulu.']);
        }

        $batch = PoBatch::find($cart['batch_id']);
        if (!$batch || $batch->status !== 'open' || now()->greaterThanOrEqualTo($batch->order_deadline)) {
            $request->session()->forget('goguma_cart');
            return redirect()->route('customer.catalog')
                ->withErrors(['cart' => 'Batch PO pada keranjang sudah ditutup.']);
        }

        $deliveryAreas = DeliveryArea::where('is_active', true)
            ->where('distance_km', '<=', 10)
            ->orderBy('area_name')
            ->get();

        $subtotal = collect($cart['items'])->sum(fn($item) => $item['price'] * $item['quantity']);

        return view('customer.checkout', [
            'batch' => $batch,
            'items' => $cart['items'],
            'subtotal' => $subtotal,
            'deliveryAreas' => $deliveryAreas,
        ]);
    }

    public function processCheckout(Request $request): RedirectResponse
    {
        $cart = $this->getCart($request);
        if (empty($cart['batch_id']) || empty($cart['items'])) {
            return redirect()->route('customer.catalog')
                ->withErrors(['checkout' => 'Keranjang kosong.']);
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'whatsapp_number' => ['required', 'string', 'min:8', 'max:20'],
            'pickup_method' => ['required', 'in:pickup,courier'],
            'delivery_area_id' => ['required_if:pickup_method,courier', 'nullable', 'integer', 'exists:delivery_areas,id'],
            'shipping_address' => ['required_if:pickup_method,courier', 'nullable', 'string', 'max:500'],
            'agreed_terms' => ['accepted'],
        ], [
            'agreed_terms.accepted' => 'Anda wajib menyetujui aturan pengambilan pesanan sebelum checkout.',
        ]);

        try {
            $result = $this->orderService->createOrder([
                'po_batch_id' => $cart['batch_id'],
                'items' => array_values($cart['items']),
                'customer_name' => $validated['customer_name'],
                'whatsapp_number' => $validated['whatsapp_number'],
                'pickup_method' => $validated['pickup_method'],
                'delivery_area_id' => $validated['delivery_area_id'] ?? null,
                'shipping_address' => $validated['shipping_address'] ?? null,
                'agreed_terms' => true,
            ]);

            $request->session()->forget('goguma_cart');

            return redirect()->to($result['invoice_url'])
                ->with('success', "Pesanan {$result['order']->order_number} berhasil dibuat. Silakan selesaikan pembayaran.");
        } catch (Exception $e) {
            return back()->withInput()->withErrors(['checkout' => $e->getMessage()]);
        }
    }

    private function getCart(Request $request): array
    {
        return $request->session()->get('goguma_cart', [
            'batch_id' => null,
            'items' => [],
        ]);
    }
}
