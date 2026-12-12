@extends('layouts.admin')

@section('title', 'Data Pelanggan — Goguma Hub')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-roast">Data Pelanggan</h1>
        <p class="text-sm text-roast/70">Dikelompokkan berdasarkan nomor WhatsApp dengan penanda pelanggan pembelian ulang (minimal 2 pesanan).</p>
    </div>

    <div class="rounded-3xl bg-white border border-roast/10 p-4 sm:p-6 shadow-sm overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="border-b border-roast/10 text-xs uppercase text-roast/60">
                <tr>
                    <th class="py-3 pr-4">Nama Pelanggan</th>
                    <th class="py-3 pr-4">Nomor WhatsApp</th>
                    <th class="py-3 pr-4">Jumlah Pesanan</th>
                    <th class="py-3 pr-4">Total Belanja</th>
                    <th class="py-3 pr-4">Pesanan Terakhir</th>
                    <th class="py-3">Status Loyalitas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-roast/10">
                @forelse ($customers as $customer)
                    <tr>
                        <td class="py-3.5 pr-4 font-bold">{{ $customer->customer_name }}</td>
                        <td class="py-3.5 pr-4 font-mono text-xs">{{ $customer->whatsapp_number }}</td>
                        <td class="py-3.5 pr-4 font-semibold">{{ $customer->order_count }}</td>
                        <td class="py-3.5 pr-4 font-bold text-goguma whitespace-nowrap">Rp {{ number_format($customer->total_spent, 0, ',', '.') }}</td>
                        <td class="py-3.5 pr-4 text-xs text-roast/75 whitespace-nowrap">{{ \Carbon\Carbon::parse($customer->last_order_at)->translatedFormat('d M Y, H:i') }}</td>
                        <td class="py-3.5">
                            @if ($customer->order_count >= 2)
                                <span class="whitespace-nowrap rounded-full bg-sage/15 text-sage px-3 py-1 text-xs font-bold">
                                    Repeat Order
                                </span>
                            @else
                                <span class="whitespace-nowrap rounded-full bg-latte text-roast/70 px-3 py-1 text-xs font-medium">
                                    Pelanggan Baru
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-roast/60">Belum ada data pelanggan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection