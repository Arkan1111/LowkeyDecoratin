<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\FinancialTransaction;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PettyCashController extends Controller
{
    /** Display the petty-cash ledger and monthly summary. */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'type' => ['nullable', Rule::in(['pemasukan', 'pengeluaran'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $selectedMonth = $filters['month'] ?? now()->format('Y-m');
        $periodStart = Carbon::createFromFormat('!Y-m', $selectedMonth)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();

        // Petty-cash entries are manual ledger rows and therefore have no payment_id.
        // Payment-linked income remains part of the general financial ledger, not petty cash.
        $pettyCashQuery = FinancialTransaction::query()->whereNull('payment_id');

        $monthlyIncome = (clone $pettyCashQuery)
            ->where('type', 'pemasukan')
            ->whereBetween('transaction_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->sum('amount');

        $monthlyExpense = (clone $pettyCashQuery)
            ->where('type', 'pengeluaran')
            ->whereBetween('transaction_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->sum('amount');

        $cashBalance = (float) (clone $pettyCashQuery)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'pemasukan' THEN amount WHEN type = 'pengeluaran' THEN -amount ELSE 0 END), 0) AS balance")
            ->value('balance');

        $monthlyTransactionCount = (clone $pettyCashQuery)
            ->whereBetween('transaction_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->count();

        $transactions = (clone $pettyCashQuery)
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('description', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->whereBetween('transaction_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('keuangan.petty-cash.index', compact(
            'selectedMonth',
            'monthlyIncome',
            'monthlyExpense',
            'cashBalance',
            'monthlyTransactionCount',
            'transactions'
        ));
    }

    /** Store a manual petty-cash income or expense. */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(['pemasukan', 'pengeluaran'])],
            'category' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'transaction_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'type.required' => 'Jenis transaksi wajib dipilih.',
            'category.required' => 'Kategori transaksi wajib diisi.',
            'amount.required' => 'Nominal transaksi wajib diisi.',
            'amount.numeric' => 'Nominal harus berupa angka.',
            'amount.gt' => 'Nominal harus lebih dari nol.',
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
            'transaction_date.date' => 'Tanggal transaksi tidak valid.',
        ]);

        DB::transaction(function () use ($validated) {
            // Lock current ledger rows while calculating the next balance.
            $ledgerRows = FinancialTransaction::query()
                ->whereNull('payment_id')
                ->lockForUpdate()
                ->get(['id', 'type', 'amount']);

            $currentBalance = 0.0;
            foreach ($ledgerRows as $row) {
                $amount = (float) $row->amount;
                $currentBalance += $row->type === 'pemasukan' ? $amount : -$amount;
            }

            $amount = round((float) $validated['amount'], 2);
            $newBalance = $validated['type'] === 'pemasukan'
                ? $currentBalance + $amount
                : $currentBalance - $amount;

            if ($validated['type'] === 'pengeluaran' && $amount > $currentBalance) {
                throw ValidationException::withMessages([
                    'amount' => 'Saldo kas kecil tidak mencukupi untuk pengeluaran ini.',
                ]);
            }

            FinancialTransaction::create([
                'payment_id' => null,
                'type' => $validated['type'],
                'category' => $validated['category'],
                'amount' => $amount,
                'balance_after' => round($newBalance, 2),
                'description' => $validated['description'] ?? null,
                'transaction_date' => $validated['transaction_date'],
                'created_by' => Auth::id(),
            ]);
        });

        return redirect()
            ->route('keuangan.kas-kecil.index', ['month' => substr($validated['transaction_date'], 0, 7)])
            ->with('success', 'Transaksi kas kecil berhasil dicatat.');
    }
}
