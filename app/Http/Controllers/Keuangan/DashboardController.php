<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\FinancialTransaction;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $timezone = config('app.timezone', 'Asia/Jakarta');
        $selectedMonth = $validated['month'] ?? now($timezone)->format('Y-m');

        $monthStart = Carbon::createFromFormat('!Y-m', $selectedMonth, $timezone);
        $monthEnd = $monthStart->copy()->endOfMonth();
        $startDate = $monthStart->toDateString();
        $endDate = $monthEnd->toDateString();

        // Pemasukan berasal dari financial_transactions agar pembayaran
        // yang juga tercatat di tabel payments tidak dihitung dua kali.
        $monthlyIncome = (float) FinancialTransaction::query()
            ->where('type', 'pemasukan')
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->sum('amount');

        // Pembayaran yang masih menunggu verifikasi pada periode terpilih.
        $pendingPayments = Payment::query()
            ->where('status', 'menunggu_verifikasi')
            ->whereBetween('created_at', [
                $monthStart->copy()->startOfDay(),
                $monthEnd->copy()->endOfDay(),
            ]);

        $pendingPaymentAmount = (float) (clone $pendingPayments)->sum('amount');
        $pendingPaymentCount = (clone $pendingPayments)->count();

        // Pelunasan tervalidasi pada periode terpilih.
        $paidPaymentCount = Payment::query()
            ->where('status', 'valid')
            ->where('payment_type', 'pelunasan')
            ->whereBetween('verified_at', [
                $monthStart->copy()->startOfDay(),
                $monthEnd->copy()->endOfDay(),
            ])
            ->count();

        // Saldo terakhir dari ledger financial_transactions.
        $cashBalance = (float) (FinancialTransaction::query()
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->value('balance_after') ?? 0);

        $recentPayments = Payment::query()
            ->with([
                'user:id,name',
                'reservation:id,reservation_code,event_date',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $recentExpenses = FinancialTransaction::query()
            ->where('type', 'pengeluaran')
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $monthlyExpense = (float) FinancialTransaction::query()
            ->where('type', 'pengeluaran')
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->sum('amount');

        $netIncome = $monthlyIncome - $monthlyExpense;

        // Grafik enam bulan berakhir pada bulan yang dipilih.
        $chartStart = $monthStart->copy()->subMonths(5)->startOfMonth();
        $periodExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', transaction_date)"
            : "DATE_FORMAT(transaction_date, '%Y-%m')";

        $chartTransactions = FinancialTransaction::query()
            ->selectRaw("{$periodExpr} as period")
            ->selectRaw("SUM(CASE WHEN type = 'pemasukan' THEN amount ELSE 0 END) as income")
            ->selectRaw("SUM(CASE WHEN type = 'pengeluaran' THEN amount ELSE 0 END) as expense")
            ->whereBetween('transaction_date', [
                $chartStart->toDateString(),
                $endDate,
            ])
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->keyBy('period');

        $chartLabels = [];
        $chartIncome = [];
        $chartExpense = [];

        $cursor = $chartStart->copy();

        for ($index = 0; $index < 6; $index++) {
            $period = $cursor->format('Y-m');
            $row = $chartTransactions->get($period);

            $chartLabels[] = $cursor->locale('id')->translatedFormat('M');
            $chartIncome[] = (float) ($row?->income ?? 0);
            $chartExpense[] = (float) ($row?->expense ?? 0);

            $cursor->addMonth();
        }

        $chartMax = max(array_merge($chartIncome, $chartExpense, [0]));

        $stats = [
            [
                'label' => 'Pemasukan Bulan Ini',
                'value' => 'Rp ' . number_format($monthlyIncome, 0, ',', '.'),
                'note' => 'Total pemasukan pada ' . $monthStart->locale('id')->translatedFormat('F Y'),
                'tone' => 'gold',
                'icon' => 'wallet',
            ],
            [
                'label' => 'Menunggu Pembayaran',
                'value' => 'Rp ' . number_format($pendingPaymentAmount, 0, ',', '.'),
                'note' => $pendingPaymentCount . ' transaksi perlu dicek',
                'tone' => 'orange',
                'icon' => 'clock',
            ],
            [
                'label' => 'Pembayaran Lunas',
                'value' => number_format($paidPaymentCount, 0, ',', '.'),
                'note' => 'Pelunasan tervalidasi pada periode ini',
                'tone' => 'green',
                'icon' => 'check',
            ],
            [
                'label' => 'Saldo Kas Kecil',
                'value' => 'Rp ' . number_format($cashBalance, 0, ',', '.'),
                'note' => 'Saldo berdasarkan transaksi terakhir',
                'tone' => 'gold',
                'icon' => 'cash',
            ],
        ];

        $monthLabel = $monthStart->locale('id')->translatedFormat('F Y');

        return view('keuangan.dashboard', compact(
            'selectedMonth',
            'monthLabel',
            'stats',
            'monthlyIncome',
            'pendingPaymentAmount',
            'pendingPaymentCount',
            'paidPaymentCount',
            'cashBalance',
            'recentPayments',
            'recentExpenses',
            'monthlyExpense',
            'netIncome',
            'chartLabels',
            'chartIncome',
            'chartExpense',
            'chartMax',
        ));
    }
}
