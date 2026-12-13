@extends('layouts.customer')

@section('title', 'Tagihan ' . $order->order_number . ' — Goguma Hub')

@section('content')
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="rounded-3xl bg-white border border-roast/10 p-6 sm:p-8 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-roast/10">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-goguma">Tagihan Pre-Order</p>
                    <h1 class="text-2xl font-extrabold text-roast">{{ $order->order_number }}</h1>
                </div>
                <span class="self-start sm:self-auto inline-flex items-center whitespace-nowrap rounded-full bg-latte px-3.5 py-1 text-xs font-bold text-roast">
                    Status: {{ str_replace('_', ' ', strtoupper($order->status)) }}
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 py-6">
                <div class="space-y-3 text-sm">
                    <p><span class="text-roast/65">Pelanggan:</span> <strong>{{ $order->customer_name }}</strong></p>
                    <p><span class="text-roast/65">WhatsApp:</span> <strong>{{ $order->whatsapp_number }}</strong></p>
                    <p><span class="text-roast/65">Batch:</span> <strong>{{ $order->batch->batch_name }}</strong></p>
                    <p><span class="text-roast/65">Batas Pembayaran:</span> <strong class="text-goguma">{{ $deadline->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</strong></p>

                    <div class="pt-3 border-t border-roast/10 space-y-1.5">
                        @foreach ($order->items as $item)
                            <div class="flex justify-between gap-3 text-roast/75">
                                <span>{{ $item->product->name }} × {{ $item->quantity }}</span>
                                <span>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                        <div class="flex justify-between">
                            <span>Subtotal</span>
                            <span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Ongkos Kirim</span>
                            <span>Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Kode Unik</span>
                            <span class="font-semibold">{{ $order->unique_code }}</span>
                        </div>
                        <div class="flex justify-between text-base font-extrabold text-goguma pt-2 border-t border-roast/10">
                            <span>Total Tagihan</span>
                            <span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl bg-latte p-5 flex flex-col items-center justify-center text-center">
                    @if ($order->status === 'menunggu_verifikasi')
                        <p class="text-sm font-bold text-roast">Bukti sedang diperiksa staf. Tidak perlu membayar lagi.</p>
                    @elseif (!$uploadUrl)
                        <p class="text-sm font-bold text-roast">
                            {{ $order->status === 'menunggu_pembayaran' ? 'Batas unggah sudah berakhir. Hubungi staf Goguma Hub.' : 'Pembayaran untuk pesanan ini sudah ditutup.' }}
                        </p>
                    @elseif (is_file(public_path('images/qris-goguma.png')))
                        <p class="text-xs font-bold uppercase tracking-wider text-roast mb-2">Scan QRIS Goguma Hub</p>
                        <img src="{{ asset('images/qris-goguma.png') }}" alt="QRIS Goguma Hub" class="w-44 h-44 object-contain rounded-xl bg-white p-2 border border-roast/10">
                        <p class="text-[11px] text-roast/70 mt-2">
                            Jika belum membayar, transfer tepat <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong> agar mudah diverifikasi staf.
                        </p>
                    @else
                        <div class="w-44 h-44 rounded-xl bg-white border border-dashed border-roast/30 flex flex-col items-center justify-center text-xs text-roast p-3 gap-2">
                            <strong class="text-goguma">SIMULASI / DEMO</strong>
                            <p>QRIS belum tersedia. Jangan melakukan pembayaran. Gunakan gambar contoh untuk uji unggah.</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Notifikasi Penolakan Pembayaran --}}
            @if ($order->payment && $order->payment->status === 'rejected')
                <div class="mb-5 rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-700">
                    <p class="font-bold">Bukti Pembayaran Ditolak</p>
                    <p class="mt-1">Alasan: {{ $order->payment->rejection_reason }}</p>
                    @if ($uploadUrl)
                        <p class="text-xs mt-1">Silakan unggah ulang bukti pembayaran yang jelas sebelum batas waktu.</p>
                    @endif
                </div>
            @endif

            {{-- Form Unggah Bukti Pembayaran --}}
            @if ($uploadUrl)
                <form action="{{ $uploadUrl }}" method="POST" enctype="multipart/form-data" class="pt-5 border-t border-roast/10 space-y-3">
                    @csrf
                    <label for="proof_image" class="block text-sm font-bold text-roast">
                        {{ ($order->payment && $order->payment->proof_image_path) ? 'Unggah Ulang Bukti Pembayaran (JPG/PNG, maks 2 MB)' : 'Unggah Bukti Pembayaran (JPG/PNG, maks 2 MB)' }}
                    </label>
                    <input type="file" id="proof_image" name="proof_image" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="block w-full text-sm text-roast file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-goguma file:text-white hover:file:bg-gogumaDark" required>
                    <button type="submit" class="rounded-xl bg-roast hover:bg-goguma text-white px-5 py-2.5 text-sm font-semibold transition">
                        Kirim Bukti Pembayaran
                    </button>
                </form>
            @endif
        </div>
    </div>
@endsection
