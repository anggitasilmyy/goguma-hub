@extends('layouts.customer')

@section('title', 'Katalog Pre-Order — Goguma Hub')

@section('content')
    {{-- Hero & Batch Aktif --}}
    <section class="rounded-3xl bg-latte p-5 sm:p-8 mb-8 border border-roast/10">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
            <div class="max-w-xl">
                <span class="inline-block rounded-full bg-goguma/15 text-goguma px-3 py-1 text-xs font-semibold mb-3">
                    Pre-Order Berbasis Batch
                </span>
                <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-roast mb-2">
                    Hangatnya Goguma Pilihan, Dipanggang Sesuai Batch.
                </h1>
                <p class="text-sm sm:text-base text-roast/75">
                    Pilih batch PO yang sedang dibuka, tambahkan menu favorit ke keranjang, dan pantau pesananmu secara real-time tanpa perlu daftar akun.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 lg:w-1/2">
                @forelse ($activeBatches as $batch)
                    <div class="rounded-2xl bg-cream p-4 border border-roast/10 shadow-sm">
                        <div class="flex items-start justify-between gap-2 mb-1.5">
                            <span class="min-w-0 font-bold text-sm leading-snug text-roast">{{ $batch->batch_name }}</span>
                            <span class="shrink-0 whitespace-nowrap rounded-full bg-sage/15 text-sage px-2.5 py-0.5 text-xs font-semibold">
                                Sisa {{ $batch->remaining_quota }}/{{ $batch->quota }}
                            </span>
                        </div>
                        <p class="text-xs text-roast/70">Produksi: <strong>{{ $batch->production_date->translatedFormat('d M Y') }}</strong></p>
                        <p class="text-xs text-goguma font-medium mt-0.5">
                            Batas PO: {{ $batch->order_deadline->translatedFormat('d M Y, H:i') }} WIB
                        </p>
                    </div>
                @empty
                    <div class="sm:col-span-2 rounded-2xl bg-cream p-4 border border-roast/10 text-sm text-roast/75">
                        Belum ada batch PO yang dibuka saat ini. Silakan cek kembali nanti atau lacak pesanan yang sudah ada.
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- Ringkasan Keranjang Aktif (Satu Batch) --}}
    @if (!empty($cart['items']) && $cartBatch)
        <section class="mb-8 rounded-2xl bg-white border border-goguma/30 p-4 sm:p-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
                <div>
                    <p class="text-xs uppercase tracking-wider text-goguma font-bold">Keranjang Aktif — {{ $cartBatch->batch_name }}</p>
                    <p class="text-xs text-roast/70">1 keranjang berlaku khusus untuk satu batch PO (Sisa kuota batch: {{ $cartBatch->remaining_quota }} unit).</p>
                </div>
                <a href="{{ route('customer.checkout') }}" class="inline-flex justify-center items-center rounded-xl bg-goguma hover:bg-gogumaDark text-white px-4 py-2.5 text-sm font-semibold transition">
                    Lanjut ke Checkout
                </a>
            </div>
            <div class="divide-y divide-roast/10 text-sm">
                @foreach ($cart['items'] as $item)
                    <div class="py-2 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <span class="font-semibold">{{ $item['name'] }}</span>
                            <span class="text-roast/70">× {{ $item['quantity'] }}</span>
                        </div>
                        <div class="flex shrink-0 items-center gap-3">
                            <span class="font-semibold whitespace-nowrap">Rp {{ number_format($item['price'] * $item['quantity'], 0, ',', '.') }}</span>
                            <form action="{{ route('customer.cart.remove', $item['product_id']) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs text-red-600 hover:underline">Hapus</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Katalog Produk --}}
    <section>
        <div class="flex items-center justify-between mb-5">
            <h2 class="text-xl sm:text-2xl font-bold text-roast">Menu Pre-Order</h2>
            <span class="text-xs text-roast/65">{{ $products->count() }} produk tersedia</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach ($products as $product)
                <article class="rounded-3xl bg-white border border-roast/10 overflow-hidden shadow-sm flex flex-col">
                    <a href="{{ route('customer.product.show', $product->slug) }}" class="block aspect-[4/3] bg-latte overflow-hidden">
                        @if ($product->image_path)
                            <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" class="w-full h-full object-cover hover:scale-105 transition duration-300">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-roast/40 text-sm font-medium">
                                Foto {{ $product->name }}
                            </div>
                        @endif
                    </a>

                    <div class="p-4 flex-1 flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex flex-col gap-0.5">
                                <a href="{{ route('customer.product.show', $product->slug) }}" class="font-bold text-base leading-snug text-roast hover:text-goguma transition">
                                    {{ $product->name }}
                                </a>
                                <span class="font-bold text-goguma whitespace-nowrap">
                                    Rp {{ number_format($product->price, 0, ',', '.') }}
                                </span>
                            </div>
                            <p class="text-sm text-roast/70 mt-1.5 line-clamp-2">
                                {{ $product->description }}
                            </p>
                        </div>

                        @if ($activeBatches->isNotEmpty())
                            <form action="{{ route('customer.cart.add') }}" method="POST" class="space-y-2.5 pt-2 border-t border-roast/10">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <select name="po_batch_id" aria-label="Pilih batch" class="w-full h-10 rounded-xl border border-roast/20 bg-cream px-2.5 text-xs font-medium text-roast focus:outline-none focus:border-goguma" required>
                                    @foreach ($activeBatches as $batch)
                                        <option value="{{ $batch->id }}">
                                            {{ $batch->batch_name }} (sisa {{ $batch->remaining_quota }})
                                        </option>
                                    @endforeach
                                </select>
                                <div class="grid grid-cols-[4.5rem_1fr] gap-2">
                                    <input type="number" name="quantity" value="1" min="1" max="50" aria-label="Jumlah" class="h-10 w-full rounded-xl border border-roast/20 bg-cream px-2 text-sm font-semibold text-center text-roast focus:outline-none focus:border-goguma" required>
                                    <button type="submit" class="h-10 rounded-xl bg-roast hover:bg-goguma text-white text-sm font-semibold whitespace-nowrap transition">
                                        + Keranjang
                                    </button>
                                </div>
                            </form>
                        @else
                            <button type="button" disabled class="w-full h-10 rounded-xl bg-roast/15 text-roast/50 text-sm font-semibold cursor-not-allowed">
                                Batch PO Belum Dibuka
                            </button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endsection