@extends('layouts.admin')

@section('title', 'Manajemen Batch PO — Goguma Hub')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-roast">Manajemen Batch PO</h1>
        <p class="text-sm text-roast/70">Batas penutupan PO otomatis ditentukan pada H-2 pukul 20:00 sebelum tanggal produksi.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <form action="{{ route('staff.batches.store') }}" method="POST" class="rounded-3xl bg-white border border-roast/10 p-4 sm:p-6 shadow-sm space-y-4 lg:sticky lg:top-6">
            @csrf
            <h2 class="text-base font-bold">Buat Batch PO Baru</h2>
            <div>
                <label class="block text-xs font-bold mb-1">Nama Batch *</label>
                <input type="text" name="batch_name" placeholder="Contoh: Batch #02 - Januari" class="w-full h-10 rounded-xl border border-roast/20 bg-cream px-3 text-sm" required>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Tanggal Produksi *</label>
                <input type="date" name="production_date" class="w-full h-10 rounded-xl border border-roast/20 bg-cream px-3 text-sm" required>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Kuota Batch (Unit) *</label>
                <input type="number" name="quota" min="1" value="50" class="w-full h-10 rounded-xl border border-roast/20 bg-cream px-3 text-sm" required>
            </div>
            <button type="submit" class="w-full h-10 rounded-xl bg-goguma hover:bg-gogumaDark text-white text-sm font-bold transition">
                Buat Batch
            </button>
        </form>

        <div class="lg:col-span-2 space-y-4">
            @foreach ($batches as $batch)
                @php
                    $usedQuota = max(0, $batch->quota - $batch->remaining_quota);
                    $statusLabels = ['open' => 'Buka', 'closed' => 'Tutup', 'in_production' => 'Diproduksi', 'completed' => 'Selesai'];
                    $statusColors = ['open' => 'bg-sage/15 text-sage', 'closed' => 'bg-latte text-roast', 'in_production' => 'bg-goguma/15 text-goguma', 'completed' => 'bg-roast/10 text-roast/70'];
                    $fieldClass = 'w-full h-9 rounded-xl border border-roast/20 bg-cream px-3 text-xs font-semibold';
                @endphp
                <div class="rounded-3xl bg-white border border-roast/10 p-4 sm:p-5 shadow-sm space-y-3">
                    <div class="flex items-start justify-between gap-3 pb-3 border-b border-roast/10">
                        <div class="min-w-0">
                            <h3 class="font-extrabold text-base leading-snug">{{ $batch->batch_name }}</h3>
                            <p class="text-xs text-roast/70 mt-0.5 leading-relaxed">
                                Produksi: <strong class="whitespace-nowrap">{{ $batch->production_date->translatedFormat('d M Y') }}</strong> •
                                Batas PO: <strong class="text-goguma whitespace-nowrap">{{ $batch->order_deadline->translatedFormat('d M Y, H:i') }}</strong> •
                                Kuota Terisi: <strong>{{ $usedQuota }}/{{ $batch->quota }}</strong> (Sisa: <strong>{{ $batch->remaining_quota }}</strong>)
                            </p>
                        </div>
                        <span class="shrink-0 whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold {{ $statusColors[$batch->status] ?? 'bg-latte text-roast' }}">{{ $statusLabels[$batch->status] ?? $batch->status }}</span>
                    </div>

                    <form id="batch-update-{{ $batch->id }}" action="{{ route('staff.batches.update', $batch) }}" method="POST" class="grid grid-cols-2 xl:grid-cols-[2fr_1.4fr_0.8fr_1.3fr] gap-2.5">
                        @csrf
                        @method('PUT')
                        <label class="col-span-2 xl:col-span-1 block">
                            <span class="block text-[11px] font-semibold text-roast/65 mb-1">Nama batch</span>
                            <input type="text" name="batch_name" value="{{ $batch->batch_name }}" class="{{ $fieldClass }}" required>
                        </label>
                        <label class="block">
                            <span class="block text-[11px] font-semibold text-roast/65 mb-1">Tanggal produksi</span>
                            <input type="date" name="production_date" value="{{ $batch->production_date->format('Y-m-d') }}" class="{{ $fieldClass }}" required>
                        </label>
                        <label class="block">
                            <span class="block text-[11px] font-semibold text-roast/65 mb-1">Kuota</span>
                            <input type="number" name="quota" value="{{ $batch->quota }}" min="1" class="{{ $fieldClass }}" required>
                        </label>
                        <label class="col-span-2 xl:col-span-1 block">
                            <span class="block text-[11px] font-semibold text-roast/65 mb-1">Status</span>
                            <select name="status" class="{{ $fieldClass }}">
                                @foreach ($statusLabels as $st => $label)
                                    <option value="{{ $st }}" {{ $batch->status === $st ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                    </form>

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-1">
                        <form action="{{ route('staff.batches.start-production', $batch) }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full sm:w-auto h-9 rounded-xl bg-sage hover:bg-sage/90 text-white px-4 text-xs font-bold">
                                Mulai Produksi (Lunas → Diproduksi)
                            </button>
                        </form>
                        <button type="submit" form="batch-update-{{ $batch->id }}" class="w-full sm:w-auto h-9 rounded-xl bg-roast hover:bg-goguma text-white px-4 text-xs font-semibold">
                            Simpan Batch
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection