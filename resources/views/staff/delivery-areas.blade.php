@extends('layouts.admin')

@section('title', 'Manajemen Pengiriman — Goguma Hub')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-roast">Area & Ongkos Kirim</h1>
        <p class="text-sm text-roast/70">Aturan ongkir: Rp5.000 untuk 3 km pertama, +Rp2.000/km berikutnya, maksimal 10 km.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <form action="{{ route('staff.delivery-areas.store') }}" method="POST" class="rounded-3xl bg-white border border-roast/10 p-4 sm:p-6 shadow-sm space-y-4">
            @csrf
            <h2 class="text-base font-bold">Tambah Area Pengiriman</h2>
            <div>
                <label class="block text-xs font-bold mb-1">Nama Area *</label>
                <input type="text" name="area_name" placeholder="Contoh: Bintaro Sektor 9" class="w-full h-10 rounded-xl border border-roast/20 bg-cream px-3 text-sm" required>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Jarak (KM, maks 10 km) *</label>
                <input type="number" name="distance_km" step="0.1" min="0.1" max="10" class="w-full h-10 rounded-xl border border-roast/20 bg-cream px-3 text-sm" required>
            </div>
            <label class="flex items-center gap-2 text-xs font-semibold">
                <input type="checkbox" name="is_active" value="1" checked>
                <span>Area aktif</span>
            </label>
            <button type="submit" class="w-full h-10 rounded-xl bg-goguma hover:bg-gogumaDark text-white text-sm font-bold transition">
                Simpan Area
            </button>
        </form>

        <div class="lg:col-span-2 rounded-3xl bg-white border border-roast/10 p-4 sm:p-6 shadow-sm overflow-x-auto">
            <table class="w-full min-w-[460px] text-left text-sm">
                <thead class="border-b border-roast/10 text-xs uppercase text-roast/60">
                    <tr>
                        <th class="py-2.5 pr-4">Area</th>
                        <th class="py-2.5 pr-4">Jarak</th>
                        <th class="py-2.5 pr-4">Ongkir</th>
                        <th class="py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-roast/10">
                    @foreach ($areas as $area)
                        <tr>
                            <td class="py-3 pr-4 font-bold">{{ $area->area_name }}</td>
                            <td class="py-3 pr-4 whitespace-nowrap">{{ $area->distance_km }} km</td>
                            <td class="py-3 pr-4 whitespace-nowrap font-semibold text-goguma">Rp {{ number_format($area->shipping_cost, 0, ',', '.') }}</td>
                            <td class="py-3 text-xs"><span class="whitespace-nowrap rounded-full px-2.5 py-1 font-semibold {{ $area->is_active ? 'bg-sage/15 text-sage' : 'bg-roast/10 text-roast/60' }}">{{ $area->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection