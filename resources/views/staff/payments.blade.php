@extends('layouts.admin')

@section('title', 'Verifikasi Pembayaran — Goguma Hub')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-roast">Verifikasi Pembayaran</h1>
        <p class="text-sm text-roast/70">Cocokkan nominal dan waktu pembayaran dengan mutasi rekening. Jika ditolak, cantumkan alasan. Periksa pesan di WhatsApp sebelum mengirimnya.</p>
    </div>

    <div class="space-y-4">
        @forelse ($payments as $payment)
            @php
                $order = $payment->order;
                $canReview = $order->status === 'menunggu_verifikasi' && $payment->status === 'pending';
                $proofVersion = hash('sha256', $payment->proof_image_path);
                $waLink = $whatsappLinks[$payment->id];
                $hasFooter = $canReview || $payment->rejection_reason;
                $payLabels = ['pending' => 'Menunggu', 'verified' => 'Diterima', 'rejected' => 'Ditolak'];
                $payColors = ['pending' => 'bg-goguma/15 text-goguma', 'verified' => 'bg-sage/15 text-sage', 'rejected' => 'bg-red-50 text-red-600'];
            @endphp
            <div class="rounded-3xl bg-white border border-roast/10 p-4 sm:p-5 shadow-sm space-y-4">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 {{ $hasFooter ? 'pb-4 border-b border-roast/10' : '' }}">
                    <div class="min-w-0">
                        <p class="font-extrabold text-base">{{ $order->order_number }} — {{ $order->customer_name }}</p>
                        <p class="text-xs text-roast/65">WA: {{ $order->whatsapp_number }} • Batch: {{ optional($order->batch)->batch_name }} • Tagihan: <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong></p>
                        @if ($canReview)
                            <p class="text-xs text-roast/65">Bukti diunggah {{ $payment->updated_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</p>
                        @endif
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <span class="inline-flex h-8 items-center whitespace-nowrap rounded-full px-3 text-xs font-bold {{ $payColors[$payment->status] ?? 'bg-latte text-roast' }}">{{ $payLabels[$payment->status] ?? $payment->status }}</span>
                        <a href="{{ route('staff.payments.proof', ['payment' => $payment, 'version' => $proofVersion]) }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-8 items-center whitespace-nowrap rounded-xl bg-roast/10 hover:bg-roast/20 px-3 text-xs font-bold">
                            Lihat Bukti
                        </a>
                        @if ($waLink)
                            <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-8 items-center whitespace-nowrap rounded-xl bg-sage hover:bg-sage/90 text-white px-3 text-xs font-bold">
                                {{ $payment->status === 'verified' ? 'Konfirmasi WA' : 'Kirim Alasan via WA' }}
                            </a>
                        @endif
                    </div>
                </div>

                @if ($canReview)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5 md:gap-4">
                        <form action="{{ route('staff.payments.approve', $payment) }}" method="POST">
                            @csrf
                            <input type="hidden" name="proof_version" value="{{ $proofVersion }}">
                            <button type="submit" class="w-full h-10 rounded-xl bg-sage hover:opacity-90 text-white text-xs font-bold">
                                Terima Pembayaran (Set Lunas)
                            </button>
                        </form>

                        <form action="{{ route('staff.payments.reject', $payment) }}" method="POST" class="flex gap-2">
                            @csrf
                            <input type="hidden" name="proof_version" value="{{ $proofVersion }}">
                            <input type="text" name="rejection_reason" maxlength="500" placeholder="Alasan penolakan (wajib)..." class="min-w-0 flex-1 h-10 rounded-xl border border-roast/20 bg-cream px-3 text-xs" required>
                            <button type="submit" class="h-10 rounded-xl bg-red-600 hover:bg-red-700 text-white px-4 text-xs font-bold whitespace-nowrap">
                                Tolak
                            </button>
                        </form>
                    </div>
                @elseif ($payment->rejection_reason)
                    <p class="text-xs text-red-600">Alasan penolakan terakhir: {{ $payment->rejection_reason }}</p>
                @endif
            </div>
        @empty
            <div class="rounded-3xl bg-white border border-roast/10 p-8 text-center text-sm text-roast/65">
                Belum ada bukti pembayaran yang diunggah pelanggan.
            </div>
        @endforelse
    </div>
@endsection
