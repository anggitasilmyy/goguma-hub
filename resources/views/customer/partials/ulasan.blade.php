{{-- F4 Dashboard dan Ulasan (Audy) — UC-13 memberi rating dan ulasan.
     Dipanggil dari halaman Lacak Pesanan (customer/tracking) dengan @includeIf. --}}
{{-- Rating & Ulasan (Hanya jika status selesai & belum ada ulasan) --}}
@if ($order->status === 'selesai')
    <div class="pt-5 border-t border-roast/10">
        @if ($order->review)
            <div class="rounded-2xl bg-sage/10 border border-sage/30 p-4 text-sm">
                <p class="font-bold text-sage">Ulasan Anda: {{ $order->review->rating }} / 5</p>
                @if ($order->review->comment)
                    <p class="text-roast/80 mt-1">"{{ $order->review->comment }}"</p>
                @endif
            </div>
        @else
            <h3 class="text-base font-bold text-roast mb-3">Beri Rating & Ulasan Pesanan</h3>
            <form action="{{ route('customer.review.store', $order->order_number) }}" method="POST" class="space-y-3">
                @csrf
                <input type="hidden" name="whatsapp_number" value="{{ $order->whatsapp_number }}">
                <div>
                    <label class="block text-xs font-bold mb-1">Rating (1–5) *</label>
                    <select name="rating" class="rounded-xl border border-roast/20 bg-cream px-3 py-2 text-sm font-semibold" required>
                        <option value="5">5 — Sangat Memuaskan</option>
                        <option value="4">4 — Memuaskan</option>
                        <option value="3">3 — Cukup</option>
                        <option value="2">2 — Kurang</option>
                        <option value="1">1 — Sangat Kurang</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Komentar (Opsional)</label>
                    <textarea name="comment" rows="3" placeholder="Ceritakan pengalaman rasa & pengiriman pesananmu..." class="w-full rounded-xl border border-roast/20 bg-cream px-3.5 py-2 text-sm"></textarea>
                </div>
                <button type="submit" class="rounded-xl bg-goguma hover:bg-gogumaDark text-white px-5 py-2.5 text-sm font-bold transition">
                    Kirim Ulasan
                </button>
            </form>
        @endif
    </div>
@endif
