<?php

namespace App\Http\Controllers;

use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    // CUSTOMER: Mengirim bukti pembayaran
    public function submit(Request $request, Order $order)
    {
        $order = Order::where('id', $order->id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if (!in_array($order->payment_status, ['belum_dibayar', 'ditolak'])) {
            return back()->with('error', 'Pesanan ini tidak dapat menerima pembayaran baru.');
        }

        $data = $request->validate([
            'payment_method' => [
                'required',
                'in:transfer_bank,e_wallet',
            ],
            'payment_proof' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
        ], [
            'payment_method.required' => 'Pilih metode pembayaran.',
            'payment_proof.required' => 'Bukti pembayaran wajib diunggah.',
            'payment_proof.mimes' => 'Bukti harus berupa JPG, PNG, atau PDF.',
            'payment_proof.max' => 'Ukuran bukti maksimal 5 MB.',
        ]);

        $path = $request->file('payment_proof')
            ->store('payment-proofs', 'public');

        $oldProof = $order->payment_proof;

        $order->update([
            'payment_method' => $data['payment_method'],
            'payment_proof' => $path,
            'payment_status' => 'menunggu_verifikasi',
            'payment_note' => null,
        ]);

        if ($oldProof) {
            Storage::disk('public')->delete($oldProof);
        }

        return back()->with(
            'success',
            'Bukti pembayaran berhasil dikirim dan menunggu verifikasi.'
        );
    }

    // KEUANGAN: Melihat daftar pembayaran
    public function index()
    {
        $orders = Order::with(['user', 'items.product'])
            ->whereNotNull('payment_proof')
            ->latest()
            ->get();

        $reservationPayments = Payment::with(['reservation.details.package', 'user'])
            ->latest()
            ->get();

        return view('keuangan.pembayaran', compact('orders', 'reservationPayments'));
    }

    // KEUANGAN: Menyetujui pembayaran reservasi dekorasi
    public function approveReservationPayment(Payment $payment)
    {
        DB::transaction(function () use ($payment) {
            $payment = Payment::with('reservation')
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($payment->status !== 'menunggu_verifikasi') {
                abort(403, 'Pembayaran reservasi ini sudah diproses.');
            }

            $payment->update([
                'status' => 'valid',
                'rejection_reason' => null,
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            $reservation = $payment->reservation()->lockForUpdate()->firstOrFail();
            $totalVerified = (float) $reservation->payments()->where('status', 'valid')->sum('amount');

            if ($totalVerified >= (float) $reservation->total_amount) {
                $reservation->update(['status' => 'lunas']);
            } elseif (in_array($reservation->status, ['menunggu', 'diterima'], true)) {
                $reservation->update(['status' => 'dp_dibayar']);
            }

            $lastBalance = (float) (FinancialTransaction::latest('id')->value('balance_after') ?? 0);

            FinancialTransaction::firstOrCreate(
                ['payment_id' => $payment->id],
                [
                    'type' => 'pemasukan',
                    'category' => $payment->payment_type === 'dp' ? 'Pembayaran DP' : 'Pelunasan',
                    'amount' => $payment->amount,
                    'balance_after' => $lastBalance + (float) $payment->amount,
                    'description' => 'Pembayaran ' . strtoupper($payment->payment_type) . ' reservasi ' . $reservation->reservation_code,
                    'transaction_date' => now()->toDateString(),
                    'created_by' => Auth::id(),
                ]
            );

            Transaction::create([
                'transaction_code' => 'TRX-' . strtoupper(Str::random(8)),
                'type' => 'pemasukan',
                'description' => 'Pembayaran ' . strtoupper($payment->payment_type) . ' reservasi ' . $reservation->reservation_code,
                'amount' => $payment->amount,
                'transaction_date' => now()->toDateString(),
            ]);
        });

        return back()->with(
            'success',
            'Pembayaran reservasi berhasil diverifikasi, status reservasi diperbarui, dan dicatat sebagai pemasukan.'
        );
    }

    // KEUANGAN: Menolak pembayaran reservasi dekorasi
    public function rejectReservationPayment(Request $request, Payment $payment)
    {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $payment = Payment::whereKey($payment->id)
            ->where('status', 'menunggu_verifikasi')
            ->firstOrFail();

        $payment->update([
            'status' => 'ditolak',
            'rejection_reason' => $data['rejection_reason'],
            'verified_by' => Auth::id(),
            'verified_at' => now(),
        ]);

        return back()->with(
            'success',
            'Pembayaran reservasi ditolak. Customer dapat mengunggah ulang bukti pembayaran.'
        );
    }

    // KEUANGAN: Menyetujui pembayaran
    public function approve(Order $order)
    {
        DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->payment_status !== 'menunggu_verifikasi') {
                abort(403, 'Pembayaran ini sudah diproses atau belum dikirim.');
            }

            $order->update([
                'payment_status' => 'berhasil',
                'paid_at' => now(),
                'payment_note' => null,
            ]);

            Transaction::firstOrCreate(
                ['order_id' => $order->id],
                [
                    'transaction_code' => 'TRX-' . strtoupper(Str::random(8)),
                    'type' => 'pemasukan',
                    'description' => 'Pembayaran pesanan ' . $order->order_code,
                    'amount' => $order->total_amount,
                    'transaction_date' => now()->toDateString(),
                ]
            );
        });

        return back()->with(
            'success',
            'Pembayaran berhasil diverifikasi dan dicatat sebagai pemasukan.'
        );
    }

    // KEUANGAN: Menolak pembayaran
    public function reject(Request $request, Order $order)
    {
        $data = $request->validate([
            'payment_note' => ['required', 'string', 'max:1000'],
        ], [
            'payment_note.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $order = Order::whereKey($order->id)
            ->where('payment_status', 'menunggu_verifikasi')
            ->firstOrFail();

        $order->update([
            'payment_status' => 'ditolak',
            'payment_note' => $data['payment_note'],
        ]);

        return back()->with(
            'success',
            'Pembayaran ditolak. Customer dapat mengirim bukti pembayaran kembali.'
        );
    }
}
