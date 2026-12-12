@extends('layouts.admin')

@section('title', 'Manajemen Produk — Goguma Hub')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-roast">Manajemen Produk</h1>
        <p class="text-sm text-roast/70">Produk yang sudah pernah dipesan tidak dapat dihapus, hanya dapat dinonaktifkan.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Form Tambah Produk --}}
        <form action="{{ route('staff.products.store') }}" method="POST" enctype="multipart/form-data" class="rounded-3xl bg-white border border-roast/10 p-4 sm:p-6 shadow-sm space-y-4 lg:sticky lg:top-6">
            @csrf
            <h2 class="text-base font-bold">Tambah Produk Baru</h2>

            <div>
                <label class="block text-xs font-bold mb-1">Nama Produk *</label>
                <input type="text" name="name" class="w-full h-10 rounded-xl border border-roast/20 bg-cream px-3 text-sm" required>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Harga (Rp) *</label>
                <input type="number" name="price" min="100" step="100" class="w-full h-10 rounded-xl border border-roast/20 bg-cream px-3 text-sm" required>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Deskripsi</label>
                <textarea name="description" rows="3" class="w-full rounded-xl border border-roast/20 bg-cream px-3 py-2 text-sm"></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Foto Produk (JPG/PNG/WebP, maks 2 MB)</label>
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/*" class="block w-full text-xs text-roast/70 file:mr-3 file:h-8 file:px-3 file:rounded-lg file:border-0 file:bg-latte file:text-roast file:text-xs file:font-semibold hover:file:bg-goguma hover:file:text-white file:cursor-pointer">
            </div>
            <label class="flex items-center gap-2 text-xs font-semibold">
                <input type="checkbox" name="is_active" value="1" checked>
                <span>Aktifkan produk di katalog</span>
            </label>
            <button type="submit" class="w-full h-10 rounded-xl bg-goguma hover:bg-gogumaDark text-white text-sm font-bold transition">
                Simpan Produk
            </button>
        </form>

        {{-- Daftar Produk --}}
        <div class="lg:col-span-2 space-y-4">
            @foreach ($products as $product)
                <div class="rounded-3xl bg-white border border-roast/10 p-4 sm:p-5 shadow-sm">
                    <form action="{{ route('staff.products.update', $product) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <div class="flex items-center justify-between gap-3 pb-3 border-b border-roast/10">
                            <div class="flex min-w-0 items-center gap-3">
                                @if ($product->image_path && file_exists(storage_path('app/public/' . $product->image_path)))
                                    <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" class="w-14 h-14 shrink-0 rounded-xl object-cover bg-latte">
                                @endif
                                <div>
                                    <p class="font-bold text-base">{{ $product->name }}</p>
                                    <p class="text-xs text-roast/60">Pernah dipesan: {{ $product->order_items_count }}x</p>
                                </div>
                            </div>
                            <span class="shrink-0 whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold {{ $product->is_active ? 'bg-sage/15 text-sage' : 'bg-roast/15 text-roast/70' }}">
                                {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <input type="text" name="name" value="{{ $product->name }}" class="w-full h-9 rounded-xl border border-roast/20 bg-cream px-3 text-xs font-semibold" required>
                            <input type="number" name="price" value="{{ (int) $product->price }}" min="100" class="w-full h-9 rounded-xl border border-roast/20 bg-cream px-3 text-xs font-semibold" required>
                            <select name="is_active" class="w-full h-9 rounded-xl border border-roast/20 bg-cream px-3 text-xs font-semibold">
                                <option value="1" {{ $product->is_active ? 'selected' : '' }}>Aktif</option>
                                <option value="0" {{ !$product->is_active ? 'selected' : '' }}>Nonaktifkan</option>
                            </select>
                        </div>

                        <textarea name="description" rows="2" class="w-full rounded-xl border border-roast/20 bg-cream px-3 py-2 text-xs">{{ $product->description }}</textarea>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/*" aria-label="Ganti foto produk" class="min-w-0 max-w-full text-xs text-roast/70 file:mr-3 file:h-8 file:px-3 file:rounded-lg file:border-0 file:bg-latte file:text-roast file:text-xs file:font-semibold hover:file:bg-goguma hover:file:text-white file:cursor-pointer">
                            <div class="flex items-center gap-2">
                                <button type="submit" class="h-9 rounded-xl bg-roast hover:bg-goguma text-white px-4 text-xs font-semibold">
                                    Update Produk
                                </button>
                            </div>
                        </div>
                    </form>

                    @if (!$product->hasBeenOrdered())
                        <form action="{{ route('staff.products.destroy', $product) }}" method="POST" class="mt-2 text-right">
                            @csrf
                            @method('DELETE')
                            <button type="submit" onclick="return confirm('Hapus produk ini?')" class="text-xs text-red-600 hover:underline">
                                Hapus Produk
                            </button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endsection