@extends('layouts.customer')

@section('title', 'Checkout — Goguma Hub')

@section('content')
    <div class="mb-6">
        <a href="{{ route('customer.catalog') }}" class="text-sm text-roast/75 hover:text-goguma">← Kembali ke Katalog</a>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-roast mt-2">Checkout Pre-Order</h1>
        <p class="text-sm text-roast/70">Batch: <strong>{{ $batch->batch_name }}</strong> • Tanggal Produksi: <strong>{{ $batch->production_date->translatedFormat('d M Y') }}</strong> • Sisa Kuota: <strong>{{ $batch->remaining_quota }}</strong></p>
    </div>

    <form action="{{ route('customer.checkout.store') }}" method="POST" class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        @csrf

        <div class="lg:col-span-2 rounded-3xl bg-white border border-roast/10 p-6 sm:p-8 shadow-sm space-y-5">
            <h2 class="text-lg font-bold text-roast">Data Pelanggan & Pengambilan</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Nama Pelanggan *</label>
                    <input type="text" name="customer_name" value="{{ old('customer_name') }}" class="w-full rounded-xl border border-roast/20 bg-cream px-3.5 py-2.5 text-sm" required>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Nomor WhatsApp *</label>
                    <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number') }}" placeholder="0812xxxxxxxx" class="w-full rounded-xl border border-roast/20 bg-cream px-3.5 py-2.5 text-sm" required>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2">Metode Pengambilan *</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-center gap-3 rounded-2xl border border-roast/20 bg-cream p-3.5 cursor-pointer">
                        <input type="radio" name="pickup_method" value="pickup" {{ old('pickup_method', 'pickup') === 'pickup' ? 'checked' : '' }} class="pickup-radio">
                        <div>
                            <p class="text-sm font-bold">Ambil Sendiri</p>
                            <p class="text-xs text-roast/65">Ongkir Rp 0</p>
                        </div>
                    </label>
                    <label class="flex items-center gap-3 rounded-2xl border border-roast/20 bg-cream p-3.5 cursor-pointer">
                        <input type="radio" name="pickup_method" value="courier" {{ old('pickup_method') === 'courier' ? 'checked' : '' }} class="pickup-radio">
                        <div>
                            <p class="text-sm font-bold">Kurir</p>
                            <p class="text-xs text-roast/65">Sesuai area (maks 10 km)</p>
                        </div>
                    </label>
                </div>
            </div>

            <div id="courierFields" class="space-y-4 {{ old('pickup_method') === 'courier' ? '' : 'hidden' }}">
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Area Pengiriman *</label>
                    <select id="deliveryAreaSelect" name="delivery_area_id" class="w-full rounded-xl border border-roast/20 bg-cream px-3.5 py-2.5 text-sm">
                        <option value="" data-cost="0">-- Pilih Area Pengiriman --</option>
                        @foreach ($deliveryAreas as $area)
                            <option value="{{ $area->id }}" data-cost="{{ (float) $area->shipping_cost }}" {{ (string) old('delivery_area_id') === (string) $area->id ? 'selected' : '' }}>
                                {{ $area->area_name }} ({{ $area->distance_km }} km) — Rp {{ number_format($area->shipping_cost, 0, ',', '.') }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-1.5">Alamat Pengiriman Lengkap *</label>
                    <textarea name="shipping_address" rows="3" placeholder="Nama jalan, nomor rumah, patokan..." class="w-full rounded-xl border border-roast/20 bg-cream px-3.5 py-2.5 text-sm">{{ old('shipping_address') }}</textarea>
                </div>
            </div>

            <div class="rounded-2xl bg-latte p-4 text-xs text-roast/80 space-y-2">
                <p class="font-bold text-sm text-roast">Aturan Pengambilan Pesanan</p>
                <p>Pesanan yang siap diambil wajib diambil paling lambat pada <strong>H+1 pukul 20.00 WIB</strong> setelah tanggal produksi. Pesanan yang belum dibayar saat batch ditutup otomatis dibatalkan.</p>
                <label class="flex items-start gap-2.5 pt-1 cursor-pointer">
                    <input type="checkbox" name="agreed_terms" value="1" {{ old('agreed_terms') ? 'checked' : '' }} class="mt-0.5" required>
                    <span class="font-medium text-roast">Saya menyetujui aturan pengambilan pesanan dan ketentuan pre-order Goguma Hub. *</span>
                </label>
            </div>
        </div>

        {{-- Ringkasan Tagihan --}}
        <div class="rounded-3xl bg-white border border-roast/10 p-6 shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-roast">Rincian Pesanan</h2>

            <div class="divide-y divide-roast/10 text-sm">
                @foreach ($items as $item)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <p class="font-semibold">{{ $item['name'] }}</p>
                            <p class="text-xs text-roast/65">{{ $item['quantity'] }} × Rp {{ number_format($item['price'], 0, ',', '.') }}</p>
                        </div>
                        <span class="font-semibold">Rp {{ number_format($item['price'] * $item['quantity'], 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>

            <div class="border-t border-roast/10 pt-3 space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-roast/75">Subtotal</span>
                    <span id="subtotalDisplay" data-subtotal="{{ $subtotal }}" class="font-semibold">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-roast/75">Ongkos Kirim</span>
                    <span id="shippingDisplay" class="font-semibold">Rp 0</span>
                </div>
                <div class="flex justify-between gap-3 text-xs text-roast/65">
                    <span class="whitespace-nowrap">Kode Unik (3 digit)</span>
                    <span class="text-right">Dibuat saat checkout</span>
                </div>
                <div class="flex justify-between text-base font-extrabold text-goguma pt-2 border-t border-roast/10">
                    <span>Estimasi Total</span>
                    <span id="totalDisplay">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                </div>
            </div>

            <button type="submit" class="w-full rounded-xl bg-goguma hover:bg-gogumaDark text-white py-3 text-sm font-bold transition">
                Buat Pesanan & Lanjut Bayar
            </button>
        </div>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const radios = document.querySelectorAll('.pickup-radio');
            const courierFields = document.getElementById('courierFields');
            const areaSelect = document.getElementById('deliveryAreaSelect');
            const subtotal = Number(document.getElementById('subtotalDisplay').dataset.subtotal || 0);
            const shippingDisplay = document.getElementById('shippingDisplay');
            const totalDisplay = document.getElementById('totalDisplay');

            const formatRupiah = (num) => 'Rp ' + Number(num).toLocaleString('id-ID');

            const recalculate = () => {
                const method = document.querySelector('.pickup-radio:checked')?.value || 'pickup';
                if (method === 'courier') {
                    courierFields.classList.remove('hidden');
                    const selectedOption = areaSelect?.options[areaSelect.selectedIndex];
                    const shipping = Number(selectedOption?.dataset.cost || 0);
                    shippingDisplay.textContent = formatRupiah(shipping);
                    totalDisplay.textContent = formatRupiah(subtotal + shipping);
                } else {
                    courierFields.classList.add('hidden');
                    shippingDisplay.textContent = formatRupiah(0);
                    totalDisplay.textContent = formatRupiah(subtotal);
                }
            };

            radios.forEach((r) => r.addEventListener('change', recalculate));
            areaSelect?.addEventListener('change', recalculate);
            recalculate();
        });
    </script>
@endsection