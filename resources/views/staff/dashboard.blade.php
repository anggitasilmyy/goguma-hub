@extends('layouts.admin')

@section('title', 'Dashboard Staf — Goguma Hub')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-roast">Dashboard Staf</h1>
        <p class="text-sm text-roast/70">Ringkasan operasional pre-order, pembayaran, batch, dan produksi.</p>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 mb-8">
        <div class="rounded-2xl bg-white border border-roast/10 p-4 shadow-sm">
            <p class="text-xs text-roast/65">Pesanan Masuk</p>
            <p class="text-2xl font-extrabold text-roast mt-1">{{ $incomingOrdersCount }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-roast/10 p-4 shadow-sm">
            <p class="text-xs text-roast/65">Menunggu Verifikasi</p>
            <p class="text-2xl font-extrabold text-goguma mt-1">{{ $pendingPaymentsCount }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-roast/10 p-4 shadow-sm">
            <p class="text-xs text-roast/65">Batch Aktif</p>
            <p class="text-2xl font-extrabold text-sage mt-1">{{ $activeBatchesCount }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-roast/10 p-4 shadow-sm">
            <p class="text-xs text-roast/65">Dalam Produksi</p>
            <p class="text-2xl font-extrabold text-roast mt-1">{{ $inProductionCount }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-roast/10 p-4 shadow-sm col-span-2 sm:col-span-1">
            <p class="text-xs text-roast/65">Siap Diambil</p>
            <p class="text-2xl font-extrabold text-goguma mt-1">{{ $readyForPickupCount }}</p>
        </div>
    </div>

    <div class="rounded-3xl bg-white border border-roast/10 p-4 sm:p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h2 class="text-lg font-bold">Pesanan Terbaru</h2>
            @if (Route::has('staff.orders'))
                <a href="{{ route('staff.orders') }}" class="text-xs font-semibold text-goguma hover:underline">Kelola Semua Pesanan →</a>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="border-b border-roast/10 text-xs uppercase text-roast/60">
                    <tr>
                        <th class="py-2.5 pr-4">No. Pesanan</th>
                        <th class="py-2.5 pr-4">Pelanggan</th>
                        <th class="py-2.5 pr-4">Batch</th>
                        <th class="py-2.5 pr-4">Total</th>
                        <th class="py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-roast/10">
                    @forelse ($recentOrders as $order)
                        <tr>
                            <td class="py-3 pr-4 font-bold whitespace-nowrap">{{ $order->order_number }}</td>
                            <td class="py-3 pr-4">{{ $order->customer_name }} <span class="block text-xs text-roast/60">{{ $order->whatsapp_number }}</span></td>
                            <td class="py-3 pr-4 text-xs whitespace-nowrap">{{ optional($order->batch)->batch_name }}</td>
                            <td class="py-3 pr-4 font-semibold whitespace-nowrap">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                            <td class="py-3"><span class="whitespace-nowrap rounded-full bg-latte px-2.5 py-1 text-xs font-semibold">{{ str_replace('_', ' ', $order->status) }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-roast/60">Belum ada pesanan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection