<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Review;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * F4 Dashboard dan Ulasan (Audy) — UC-13 memberi rating dan ulasan.
 */
class ReviewController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function storeReview(Request $request, string $orderNumber): RedirectResponse
    {
        $validated = $request->validate([
            'whatsapp_number' => ['required', 'string'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $normalizedWa = $this->orderService->normalizeWhatsapp($validated['whatsapp_number']);

        $order = Order::where('order_number', strtoupper(trim($orderNumber)))
            ->where('whatsapp_number', $normalizedWa)
            ->with('review')
            ->firstOrFail();

        if ($order->status !== 'selesai') {
            return back()->withErrors(['review' => 'Ulasan hanya dapat diberikan setelah pesanan berstatus Selesai.']);
        }

        if ($order->review) {
            return back()->withErrors(['review' => 'Pesanan ini sudah memiliki ulasan.']);
        }

        Review::create([
            'order_id' => $order->id,
            'rating' => (int) $validated['rating'],
            'comment' => filled($validated['comment'] ?? null) ? trim((string) $validated['comment']) : null,
        ]);

        return back()->with('success', 'Terima kasih! Rating dan ulasan Anda telah tersimpan.');
    }
}
