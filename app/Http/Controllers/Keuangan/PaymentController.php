<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\FinancialTransaction;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class PaymentController extends Controller
{
    /** Display payments with optional search and filters. */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['menunggu_verifikasi', 'valid', 'ditolak'])],
            'payment_type' => ['nullable', Rule::in(['dp', 'pelunasan'])],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $query = Payment::query()
            ->with([
                'user:id,name',
                'reservation:id,reservation_code,event_date,venue_name,total_amount',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (!empty($filters['q'])) {
            $search = trim($filters['q']);

            $query->where(function ($builder) use ($search) {
                $builder->where('id', 'like', "%{$search}%")
                    ->orWhere('sender_name', 'like', "%{$search}%")
                    ->orWhere('bank_name', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('reservation', function ($reservationQuery) use ($search) {
                        $reservationQuery->where('reservation_code', 'like', "%{$search}%");
                    });
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['payment_type'])) {
            $query->where('payment_type', $filters['payment_type']);
        }

        if (!empty($filters['month'])) {
            $month = Carbon::createFromFormat('!Y-m', $filters['month']);
            $query->whereBetween('created_at', [
                $month->copy()->startOfMonth(),
                $month->copy()->endOfMonth(),
            ]);
        }

        $payments = $query->paginate(10)->withQueryString();

        // Summary cards are system-wide totals, not affected by table filters.
        $summary = [
            'total_count' => Payment::count(),
            'total_amount' => (float) Payment::sum('amount'),
            'pending_count' => Payment::where('status', 'menunggu_verifikasi')->count(),
            'pending_amount' => (float) Payment::where('status', 'menunggu_verifikasi')->sum('amount'),
            'valid_count' => Payment::where('status', 'valid')->count(),
            'valid_amount' => (float) Payment::where('status', 'valid')->sum('amount'),
            'rejected_count' => Payment::where('status', 'ditolak')->count(),
        ];

        return view('keuangan.pembayaran.index', [
            'payments' => $payments,
            'summary' => $summary,
            'filters' => $filters,
        ]);
    }

    /** Display a single payment and its uploaded proof. */
    public function show(Payment $payment): View
    {
        $payment->load([
            'user:id,name,email',
            'reservation:id,reservation_code,event_date,event_time,venue_name,venue_address,total_amount,status',
            'verifier:id,name',
            'transaction:id,payment_id,type,category,amount,transaction_date',
        ]);

        $proofExists = filled($payment->proof_image)
            && Storage::disk('public')->exists($payment->proof_image);

        $proofUrl = $proofExists
            ? Storage::disk('public')->url($payment->proof_image)
            : null;

        return view('keuangan.pembayaran.show', compact(
            'payment',
            'proofExists',
            'proofUrl'
        ));
    }

    /** Verify a pending payment and record its income exactly once. */
    public function verify(Payment $payment): RedirectResponse
    {
        DB::transaction(function () use ($payment) {
            $lockedPayment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($lockedPayment->status !== 'menunggu_verifikasi') {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran ini sudah diproses dan tidak dapat diverifikasi kembali.',
                ]);
            }

            $lockedPayment->loadMissing('reservation');

            $lockedPayment->update([
                'status' => 'valid',
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

            if ($lockedPayment->reservation) {
                $totalVerified = (float) $lockedPayment->reservation
                    ->payments()
                    ->where('status', 'valid')
                    ->sum('amount');

                if ($totalVerified >= (float) $lockedPayment->reservation->total_amount) {
                    $lockedPayment->reservation->update(['status' => 'lunas']);
                } elseif (in_array($lockedPayment->reservation->status, ['menunggu', 'diterima'], true)) {
                    $lockedPayment->reservation->update(['status' => 'dp_dibayar']);
                }
            }

            // Prevent duplicate income entries when a payment is verified twice.
            $transactionExists = FinancialTransaction::query()
                ->where('payment_id', $lockedPayment->id)
                ->exists();

            if (!$transactionExists) {
                $latestBalance = FinancialTransaction::query()
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->value('balance_after');

                $previousBalance = (float) ($latestBalance ?? 0);
                $amount = (float) $lockedPayment->amount;
                $paymentLabel = $lockedPayment->payment_type === 'dp' ? 'DP' : 'Pelunasan';
                $reservationCode = $lockedPayment->reservation?->reservation_code
                    ?? 'reservasi #' . $lockedPayment->reservation_id;

                FinancialTransaction::create([
                    'payment_id' => $lockedPayment->id,
                    'type' => 'pemasukan',
                    'category' => 'Pembayaran Reservasi',
                    'amount' => $lockedPayment->amount,
                    'balance_after' => $previousBalance + $amount,
                    'description' => "{$paymentLabel} {$reservationCode}",
                    'transaction_date' => now()->toDateString(),
                    'created_by' => auth()->id(),
                ]);
            }
        });

        return redirect()
            ->route('keuangan.pembayaran.show', $payment)
            ->with('success', 'Pembayaran berhasil diverifikasi dan dicatat sebagai pemasukan.');
    }

    /** Reject a pending payment with a required reason. */
    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
            'rejection_reason.max' => 'Alasan penolakan maksimal 1.000 karakter.',
        ]);

        DB::transaction(function () use ($payment, $validated) {
            $lockedPayment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($lockedPayment->status !== 'menunggu_verifikasi') {
                throw ValidationException::withMessages([
                    'payment' => 'Hanya pembayaran yang menunggu verifikasi yang dapat ditolak.',
                ]);
            }

            $lockedPayment->update([
                'status' => 'ditolak',
                'rejection_reason' => $validated['rejection_reason'],
                'verified_by' => auth()->id(),
                'verified_at' => null,
            ]);
        });

        return redirect()
            ->route('keuangan.pembayaran.show', $payment)
            ->with('success', 'Pembayaran berhasil ditolak. Alasan penolakan telah disimpan.');
    }
}
