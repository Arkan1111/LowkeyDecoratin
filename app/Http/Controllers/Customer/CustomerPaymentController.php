<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerPaymentController extends Controller
{
    /**
     * Mengunggah bukti pembayaran DP atau pelunasan oleh customer.
     */
    public function store(Request $request, Reservation $reservation)
    {
        abort_if($reservation->user_id !== Auth::id(), 403, 'Anda tidak memiliki akses ke reservasi ini.');

        if (in_array($reservation->status, ['dibatalkan', 'lunas', 'pengerjaan', 'selesai'], true)) {
            return back()->with('error', 'Status reservasi saat ini tidak memerlukan unggah pembayaran baru.');
        }

        if ($reservation->payments()->where('status', 'menunggu_verifikasi')->exists()) {
            return back()->with('error', 'Anda masih memiliki bukti pembayaran yang sedang menunggu verifikasi.');
        }

        $verifiedPaid = (float) $reservation->payments()->where('status', 'valid')->sum('amount');
        $remainingBalance = max(0, (float) $reservation->total_amount - $verifiedPaid);

        if ($remainingBalance <= 0) {
            return back()->with('error', 'Tagihan reservasi ini sudah lunas.');
        }

        $validated = $request->validate([
            'payment_type' => ['required', 'in:dp,pelunasan'],
            'amount' => ['required', 'numeric', 'min:10000', "max:{$remainingBalance}"],
            'bank_name' => ['required', 'string', 'max:100'],
            'sender_name' => ['required', 'string', 'max:150'],
            'proof_image' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'payment_type.required' => 'Jenis pembayaran wajib dipilih.',
            'payment_type.in' => 'Jenis pembayaran tidak valid.',
            'amount.required' => 'Nominal transfer wajib diisi.',
            'amount.numeric' => 'Nominal transfer harus berupa angka.',
            'amount.min' => 'Nominal transfer minimal Rp 10.000.',
            'amount.max' => 'Nominal transfer melebihi sisa tagihan (Rp ' . number_format($remainingBalance, 0, ',', '.') . ').',
            'bank_name.required' => 'Metode/bank tujuan wajib dipilih.',
            'sender_name.required' => 'Nama pemilik rekening pengirim wajib diisi.',
            'proof_image.required' => 'Bukti transfer wajib diunggah.',
            'proof_image.mimes' => 'Format bukti harus JPG, JPEG, PNG, atau PDF.',
            'proof_image.max' => 'Ukuran file bukti maksimal 5 MB.',
        ]);

        $path = $request->file('proof_image')->store('payment-proofs', 'public');

        Payment::create([
            'reservation_id' => $reservation->id,
            'user_id' => Auth::id(),
            'payment_type' => $validated['payment_type'],
            'amount' => $validated['amount'],
            'bank_name' => trim($validated['bank_name']),
            'sender_name' => trim($validated['sender_name']),
            'proof_image' => $path,
            'status' => 'menunggu_verifikasi',
        ]);

        return redirect()
            ->route('customer.reservations.show', $reservation)
            ->with('success', 'Bukti pembayaran berhasil diunggah dan sedang menunggu verifikasi tim keuangan.');
    }
}
