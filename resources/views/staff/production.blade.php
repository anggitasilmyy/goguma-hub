@extends('layouts.admin')

@section('title', 'Rekap Produksi — Goguma Hub')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-roast">Rekap Produksi</h1>
            <p class="text-sm text-roast/70">Jumlah unit per varian dari pesanan Lunas dan Diproduksi, untuk dibaca tim produksi.</p>
        </div>
        <button type="button" onclick="window.print()" class="no-print shrink-0 h-10 rounded-xl bg-roast hover:bg-goguma text-white px-4 text-xs font-bold">
            Cetak Rekap Produksi
        </button>
    </div>

    <form action="{{ route('staff.production') }}" method="GET" class="no-print mb-6">
        <select name="batch_id" onchange="this.form.submit()" aria-label="Pilih batch" class="w-full sm:w-auto max-w-full h-10 rounded-xl border border-roast/20 bg-white px-3 text-sm font-semibold">
            @foreach ($batches as $b)
                <option value="{{ $b->id }}" {{ $selectedBatchId === $b->id ? 'selected' : '' }}>
                    {{ $b->batch_name }} (Produksi {{ $b->production_date->translatedFormat('d M Y') }})
                </option>
            @endforeach
        </select>
    </form>

    <div class="max-w-2xl">
        <div class="rounded-3xl bg-white border border-roast/10 p-4 sm:p-6 shadow-sm">
            <h2 class="text-base font-bold mb-3">Rekap Jumlah Produk (Lunas / Diproduksi)</h2>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-roast/10 text-xs uppercase text-roast/60">
                    <tr>
                        <th class="py-2">Produk</th>
                        <th class="py-2 text-right">Total Unit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-roast/10">
                    @forelse ($productTotals as $row)
                        <tr>
                            <td class="py-2.5 font-semibold">{{ optional($row->product)->name }}</td>
                            <td class="py-2.5 text-right font-extrabold text-goguma">{{ $row->total_qty }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="py-4 text-center text-roast/60">Belum ada unit lunas/diproduksi pada batch ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if (Route::has('staff.ingredients'))
        <p class="no-print mt-4 text-xs text-roast/65">Kebutuhan bahan dan daftar belanja untuk batch ini ada di halaman
            <a href="{{ route('staff.ingredients', ['batch_id' => $selectedBatchId]) }}" class="font-semibold text-goguma hover:underline">Bahan &amp; Resep</a>.</p>
    @endif
@endsection
