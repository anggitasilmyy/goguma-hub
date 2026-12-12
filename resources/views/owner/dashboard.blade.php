@extends('layouts.admin')

@section('title', 'Dashboard Pemilik — Goguma Hub')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-roast">Dashboard Penjualan Pemilik</h1>
            <p class="text-sm text-roast/70">Statistik omzet, konversi pembayaran, kuota batch aktif, dan grafik performa.</p>
        </div>

        <a href="{{ route('owner.reports.csv', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="inline-flex items-center justify-center rounded-xl bg-sage hover:opacity-90 text-white px-4 py-2.5 text-xs font-bold transition">
            Ekspor Laporan CSV
        </a>
    </div>

    {{-- Filter Batch & Periode --}}
    <form action="{{ route('owner.dashboard') }}" method="GET" class="rounded-2xl bg-white border border-roast/10 p-4 mb-6 shadow-sm grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 items-end">
        <div>
            <label class="block text-xs font-bold mb-1">Batch PO</label>
            <select name="batch_id" class="w-full h-9 rounded-xl border border-roast/20 bg-cream px-3 text-xs font-semibold">
                <option value="">Semua Batch</option>
                @foreach ($batches as $batch)
                    <option value="{{ $batch->id }}" {{ (string) $selectedBatchId === (string) $batch->id ? 'selected' : '' }}>
                        {{ $batch->batch_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-bold mb-1">Tanggal Mulai</label>
            <input type="date" name="start_date" value="{{ $startDate }}" class="w-full h-9 rounded-xl border border-roast/20 bg-cream px-3 text-xs">
        </div>

        <div>
            <label class="block text-xs font-bold mb-1">Tanggal Selesai</label>
            <input type="date" name="end_date" value="{{ $endDate }}" class="w-full h-9 rounded-xl border border-roast/20 bg-cream px-3 text-xs">
        </div>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 whitespace-nowrap h-9 rounded-xl bg-goguma hover:bg-gogumaDark text-white px-4 text-xs font-bold transition">
                Terapkan Filter
            </button>
            <a href="{{ route('owner.dashboard') }}" class="h-9 rounded-xl bg-latte px-3 text-xs font-semibold flex items-center">
                Reset
            </a>
        </div>
    </form>

    {{-- Kartu KPI --}}
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 mb-8">
        <div class="rounded-2xl bg-white border border-roast/10 p-4 sm:p-5 shadow-sm flex flex-col justify-between gap-1">
            <p class="text-xs text-roast/65">Total Omzet (Terbayar)</p>
            <p class="text-xl sm:text-2xl font-extrabold whitespace-nowrap text-goguma mt-1">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p>
        </div>

        <div class="rounded-2xl bg-white border border-roast/10 p-4 sm:p-5 shadow-sm flex flex-col justify-between gap-1">
            <p class="text-xs text-roast/65">Total Unit Terjual</p>
            <p class="text-xl sm:text-2xl font-extrabold whitespace-nowrap text-roast mt-1">{{ number_format($totalUnitsSold, 0, ',', '.') }} unit</p>
        </div>

        <div class="rounded-2xl bg-white border border-roast/10 p-4 sm:p-5 shadow-sm flex flex-col justify-between gap-1">
            <p class="text-xs text-roast/65">Rata-Rata Nilai Pesanan</p>
            <p class="text-xl sm:text-2xl font-extrabold whitespace-nowrap text-roast mt-1">Rp {{ number_format($averageOrderValue, 0, ',', '.') }}</p>
        </div>

        <div class="rounded-2xl bg-white border border-roast/10 p-4 sm:p-5 shadow-sm flex flex-col justify-between gap-1">
            <p class="text-xs text-roast/65">Konversi ke Pembayaran Lunas</p>
            <p class="text-xl sm:text-2xl font-extrabold whitespace-nowrap text-sage mt-1">{{ $conversionRate }}%</p>
        </div>

        <div class="rounded-2xl bg-white border border-roast/10 p-4 sm:p-5 shadow-sm flex flex-col justify-between gap-1">
            <p class="text-xs text-roast/65">Rata-Rata Rating Pelanggan</p>
            <p class="text-xl sm:text-2xl font-extrabold whitespace-nowrap text-goguma mt-1">{{ number_format($averageRating, 1) }} / 5.0</p>
        </div>

        <div class="rounded-2xl bg-white border border-roast/10 p-4 sm:p-5 shadow-sm flex flex-col justify-between gap-1">
            <p class="text-xs text-roast/65">Sisa Kuota Batch Aktif</p>
            <p class="text-xl sm:text-2xl font-extrabold whitespace-nowrap text-sage mt-1">{{ number_format($activeBatchRemainingQuota, 0, ',', '.') }} unit</p>
        </div>
    </div>

    {{-- Grafik Chart.js --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-3xl bg-white border border-roast/10 p-4 sm:p-6 shadow-sm">
            <h2 class="text-base font-bold text-roast mb-4">Omzet per Minggu</h2>
            <div class="relative h-64"><canvas id="weeklyRevenueChart"></canvas></div>
        </div>

        <div class="rounded-3xl bg-white border border-roast/10 p-4 sm:p-6 shadow-sm">
            <h2 class="text-base font-bold text-roast mb-4">Jumlah Unit Terjual per Produk</h2>
            <div class="relative h-64"><canvas id="productUnitsChart"></canvas></div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const weeklyLabels = @json($weeklyLabels);
            const weeklyRevenues = @json($weeklyRevenues);
            const productLabels = @json($productLabels);
            const productUnits = @json($productUnits);

            new Chart(document.getElementById('weeklyRevenueChart'), {
                type: 'line',
                data: {
                    labels: weeklyLabels,
                    datasets: [{
                        label: 'Omzet Mingguan (Rp)',
                        data: weeklyRevenues,
                        borderColor: '#D96B27',
                        backgroundColor: 'rgba(217, 107, 39, 0.14)',
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        pointBackgroundColor: '#7C3A2D'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { label: (ctx) => 'Rp ' + Number(ctx.parsed.y).toLocaleString('id-ID') } }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { callback: (v) => v >= 1000000 ? 'Rp ' + (v / 1000000).toLocaleString('id-ID') + ' jt' : 'Rp ' + (v / 1000).toLocaleString('id-ID') + ' rb' }
                        }
                    }
                }
            });

            new Chart(document.getElementById('productUnitsChart'), {
                type: 'bar',
                data: {
                    labels: productLabels,
                    datasets: [{
                        label: 'Unit Terjual',
                        data: productUnits,
                        backgroundColor: '#7C3A2D',
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: {
                            ticks: {
                                autoSkip: false,
                                maxRotation: 0,
                                // Nama produk dipecah per kata agar tidak miring
                                callback: function (value) { return String(this.getLabelForValue(value)).replace('Goguma ', '').split(' '); }
                            }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 }
                        }
                    }
                }
            });
        });
    </script>
@endsection