@extends('layouts.customer')

@section('title', $product->name . ' — Goguma Hub')

@section('content')
    <div class="mb-5">
        <a href="{{ route('customer.catalog') }}" class="text-sm text-roast/75 hover:text-goguma">← Kembali ke Katalog</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-start">
        <div class="rounded-3xl bg-latte border border-roast/10 overflow-hidden aspect-4/3">
            @if ($product->image_path)
                <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
            @else
                <div class="w-full h-full flex items-center justify-center text-roast/45 text-base font-medium">
                    {{ $product->name }}
                </div>
            @endif
        </div>

        <div class="rounded-3xl bg-white border border-roast/10 p-6 sm:p-8 shadow-sm space-y-5">
            <div>
                <span class="inline-block rounded-full bg-goguma/15 text-goguma px-3 py-1 text-xs font-semibold mb-2">
                    Detail Produk Pre-Order
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-roast">{{ $product->name }}</h1>
                <p class="text-2xl font-bold text-goguma mt-2">
                    Rp {{ number_format($product->price, 0, ',', '.') }}
                </p>
            </div>

            <p class="text-sm sm:text-base text-roast/80 leading-relaxed">
                {{ $product->description }}
            </p>

            @if ($activeBatches->isNotEmpty())
                <form action="{{ route('customer.cart.add') }}" method="POST" class="space-y-4 pt-4 border-t border-roast/10">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                    <div>
                        <label class="block text-sm font-semibold mb-1.5">Pilih Batch PO Aktif</label>
                        <select name="po_batch_id" class="w-full rounded-xl border border-roast/20 bg-cream px-3.5 py-2.5 text-sm" required>
                            @foreach ($activeBatches as $batch)
                                <option value="{{ $batch->id }}">
                                    {{ $batch->batch_name }} — Produksi {{ $batch->production_date->translatedFormat('d M Y') }} (Sisa {{ $batch->remaining_quota }} kuota)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1.5">Jumlah Pembelian</label>
                        <input type="number" name="quantity" value="1" min="1" max="50" class="w-32 rounded-xl border border-roast/20 bg-cream px-3.5 py-2.5 text-sm font-semibold" required>
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-goguma hover:bg-gogumaDark text-white py-3 text-sm font-bold transition">
                        Masukkan ke Keranjang
                    </button>
                </form>
            @else
                <div class="rounded-2xl bg-latte p-4 text-sm text-roast/75">
                    Saat ini belum ada batch PO yang terbuka untuk produk ini.
                </div>
            @endif
        </div>
    </div>
@endsection