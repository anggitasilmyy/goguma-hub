<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * F2 Pembayaran QRIS dan Verifikasi (Nova) — UC-05 sampai UC-08.
 */
class PaymentController extends Controller
{
    public function invoice(string $orderNumber): View
    {
        $order = Order::where('order_number', $orderNumber)
            ->with(['items.product', 'batch', 'deliveryArea', 'payment'])
            ->firstOrFail();

        $deadline = $this->paymentDeadline($order);

        return view('customer.invoice', [
            'order' => $order,
            'deadline' => $deadline,
            'uploadUrl' => $this->canUpload($order, $order->payment)
                ? URL::temporarySignedRoute('customer.payment.upload', $deadline, ['order' => $orderNumber])
                : null,
        ]);
    }

    private function paymentDeadline(Order $order): Carbon
    {
        // Batas dari checkout tetap berlaku jika jadwal PO berubah.
        return $order->payment_deadline->min($order->batch->order_deadline);
    }

    private function canUpload(Order $order, ?Payment $payment): bool
    {
        return $order->batch->status === 'open'
            && now()->lt($this->paymentDeadline($order))
            && in_array($order->status, ['menunggu_pembayaran', 'menunggu_verifikasi'], true)
            && in_array($payment?->status, ['pending', 'rejected'], true);
    }

    public function uploadPaymentProof(Request $request, string $orderNumber): RedirectResponse
    {
        $request->validate([
            'proof_image' => ['bail', 'required', 'file', 'max:2048', 'image', 'mimes:jpg,jpeg,png', 'extensions:jpg,jpeg,png'],
        ], [
            'proof_image.required' => 'Pilih foto bukti pembayaran.',
            'proof_image.max' => 'Ukuran bukti pembayaran maksimal 2 MB.',
            'proof_image.image' => 'Bukti pembayaran harus berupa gambar JPG atau PNG.',
            'proof_image.mimes' => 'Format bukti pembayaran harus JPG atau PNG.',
            'proof_image.extensions' => 'Ekstensi file harus JPG, JPEG, atau PNG.',
        ]);

        $path = null;
        try {
            $oldPath = DB::transaction(function () use ($request, $orderNumber, &$path) {
                $order = Order::where('order_number', $orderNumber)->lockForUpdate()->firstOrFail();
                $order->setRelation('batch', $order->batch()->sharedLock()->firstOrFail());
                $payment = $order->payment()->lockForUpdate()->firstOrFail();

                if (!$this->canUpload($order, $payment)) {
                    throw ValidationException::withMessages(['payment' => 'Unggahan ditutup. Periksa status pesanan dan batas waktu pembayaran.']);
                }

                $oldPath = $payment->proof_image_path;
                $path = $request->file('proof_image')->store('payments/' . $order->order_number, 'local');
                if (!$path) {
                    throw ValidationException::withMessages(['proof_image' => 'Bukti gagal disimpan. Silakan coba lagi.']);
                }

                $payment->update([
                    'proof_image_path' => $path,
                    'status' => 'pending',
                    'rejection_reason' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                ]);

                $order->update(['status' => 'menunggu_verifikasi']);

                return $oldPath;
            });
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        // Hapus bukti lama hanya setelah penggantinya tersimpan dan transaksi berhasil.
        if ($oldPath && $oldPath !== $path) {
            Storage::disk('local')->delete($oldPath);
        }

        return redirect()->to(URL::signedRoute('customer.invoice', ['order' => $orderNumber]))
            ->with('success', 'Bukti pembayaran berhasil diunggah dan sedang menunggu verifikasi staf.');
    }

    public function payments(): View
    {
        $payments = Payment::whereNotNull('proof_image_path')
            ->with(['order.batch', 'order.items.product', 'verifier'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('updated_at')
            ->orderBy('id')
            ->get();

        return view('staff.payments', [
            'payments' => $payments,
            'whatsappLinks' => $payments->mapWithKeys(fn (Payment $payment) => [
                $payment->id => $this->whatsappLink($payment),
            ]),
        ]);
    }

    public function viewPaymentProof(Request $request, Payment $payment): StreamedResponse
    {
        $path = $payment->proof_image_path;
        abort_unless($path && str_starts_with($path, 'payments/') && Storage::disk('local')->exists($path), 404);
        abort_if($request->has('version') && $request->query('version') !== hash('sha256', $path), 409);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approvePayment(Request $request, Payment $payment): RedirectResponse
    {
        $this->reviewPayment($request, $payment, null);

        return back()->with('success', "Pembayaran pesanan {$payment->order->order_number} disetujui (Status: Lunas).");
    }

    public function rejectPayment(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan pembayaran wajib diisi.',
        ]);

        $this->reviewPayment($request, $payment, trim($validated['rejection_reason']));

        return back()->with('success', "Bukti pembayaran pesanan {$payment->order->order_number} ditolak.");
    }

    private function reviewPayment(Request $request, Payment $payment, ?string $reason): void
    {
        $request->validate(['proof_version' => ['required', 'string', 'size:64']]);

        DB::transaction(function () use ($request, $payment, $reason) {
            // Urutan kunci sama dengan unggahan. Jangan putuskan bukti yang sudah diganti.
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();
            $lockedPayment = $order->payment()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $path = $lockedPayment->proof_image_path;
            $target = $reason === null ? 'lunas' : 'menunggu_pembayaran';

            if ($lockedPayment->status !== 'pending' || !$order->canTransitionTo($target)
                || !$path || !hash_equals(hash('sha256', $path), $request->input('proof_version'))
                || !Storage::disk('local')->exists($path)) {
                throw ValidationException::withMessages(['payment' => 'Status atau bukti sudah berubah. Muat ulang dan periksa kembali bukti pembayaran.']);
            }

            $lockedPayment->update([
                'status' => $reason === null ? 'verified' : 'rejected',
                'rejection_reason' => $reason,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            $order->update(['status' => $target]);
        });
    }

    private function whatsappLink(Payment $payment): ?string
    {
        $order = $payment->order;
        if (!preg_match('/^[1-9][0-9]{7,14}$/D', $order->whatsapp_number)) {
            return null;
        }

        $message = "Halo {$order->customer_name}, ";
        if ($payment->status === 'verified' && in_array($order->status, ['lunas', 'diproduksi', 'siap', 'selesai', 'tidak_diambil'], true)) {
            $method = $order->pickup_method === 'courier' ? 'diantar kurir' : 'diambil di tempat';
            $message .= "pesanan {$order->order_number} sebesar Rp " . number_format($order->total_amount, 0, ',', '.') . " sudah lunas. ";
            $message .= "Tanggal produksi " . $order->batch->production_date->translatedFormat('d M Y') . ", pesanan {$method}.";
        } elseif ($payment->status === 'rejected' && $order->status === 'menunggu_pembayaran') {
            $message .= "bukti pembayaran pesanan {$order->order_number} ditolak. Alasan: {$payment->rejection_reason}\n";
            if ($this->canUpload($order, $payment)) {
                $message .= 'Silakan unggah ulang melalui ' . URL::temporarySignedRoute(
                    'customer.invoice', $this->paymentDeadline($order), ['order' => $order->order_number]
                );
            } else {
                $message .= 'Batas unggah sudah berakhir. Hubungi staf Goguma Hub.';
            }
        } else {
            return null;
        }

        return 'https://wa.me/' . $order->whatsapp_number . '?text=' . rawurlencode($message);
    }
}
