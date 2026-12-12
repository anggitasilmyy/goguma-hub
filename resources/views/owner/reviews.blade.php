@extends('layouts.admin')

@section('title', 'Ulasan Pelanggan — Goguma Hub')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-roast">Ulasan Pelanggan</h1>
            <p class="text-sm text-roast/70">Rating dan komentar setelah pesanan berstatus Selesai.</p>
        </div>

        <form action="{{ route('owner.reviews') }}" method="GET" class="flex items-center gap-2">
            <select name="rating" onchange="this.form.submit()" class="h-9 rounded-xl border border-roast/20 bg-white px-3 text-xs font-semibold">
                <option value="">Semua Rating (1–5)</option>
                @for ($i = 5; $i >= 1; $i--)
                    <option value="{{ $i }}" {{ (string) $ratingFilter === (string) $i ? 'selected' : '' }}>
                        Rating {{ $i }} Bintang
                    </option>
                @endfor
            </select>
        </form>
    </div>

    <div class="space-y-4">
        @forelse ($reviews as $review)
            <div class="rounded-3xl bg-white border border-roast/10 p-4 sm:p-5 shadow-sm space-y-2">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="font-extrabold text-sm">{{ optional($review->order)->customer_name }}</span>
                        <span class="text-xs text-roast/60">• {{ optional($review->order)->order_number }} • {{ optional(optional($review->order)->batch)->batch_name }}</span>
                    </div>
                    <span class="shrink-0 whitespace-nowrap rounded-full bg-goguma/15 text-goguma px-3 py-1 text-xs font-bold">
                        ★ {{ $review->rating }} / 5
                    </span>
                </div>

                @if ($review->comment)
                    <p class="text-sm text-roast/85">"{{ $review->comment }}"</p>
                @else
                    <p class="text-xs text-roast/50 italic">Tidak ada komentar tertulis.</p>
                @endif

                <p class="text-[11px] text-roast/55">{{ $review->created_at->translatedFormat('d M Y, H:i') }}</p>
            </div>
        @empty
            <div class="rounded-3xl bg-white border border-roast/10 p-8 text-center text-sm text-roast/60">
                Belum ada ulasan yang sesuai filter.
            </div>
        @endforelse
    </div>
@endsection