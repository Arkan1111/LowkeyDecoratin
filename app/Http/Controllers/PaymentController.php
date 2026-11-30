<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Http\Request;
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

        return view('keuangan.pembayaran', compact('orders'));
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
