<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\FinancialTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class FinancialReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $periodQuery = $this->periodQuery($filters);

        // Ringkasan dihitung dari seluruh transaksi dalam periode, bukan dari hasil pencarian tabel.
        $totalIncome = (clone $periodQuery)
            ->where('type', 'pemasukan')
            ->sum('amount');

        $totalExpense = (clone $periodQuery)
            ->where('type', 'pengeluaran')
            ->sum('amount');

        $totalTransactions = (clone $periodQuery)->count();
        $netAmount = (float) $totalIncome - (float) $totalExpense;

        $transactionsQuery = (clone $periodQuery)
            ->with([
                'creator:id,name',
                'payment.user:id,name',
                'payment.reservation:id,reservation_code,event_date',
            ])
            ->when($filters['type'], function ($query, $type) {
                $query->where('type', $type);
            })
            ->when($filters['search'], function ($query, $search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('category', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('creator', function ($creatorQuery) use ($search) {
                            $creatorQuery->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('payment.user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('payment.reservation', function ($reservationQuery) use ($search) {
                            $reservationQuery->where('reservation_code', 'like', "%{$search}%");
                        });
                });
            });

        $transactions = $transactionsQuery
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $periodExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', transaction_date)"
            : "DATE_FORMAT(transaction_date, '%Y-%m')";

        $monthlyRows = (clone $periodQuery)
            ->selectRaw("{$periodExpr} as period")
            ->selectRaw("SUM(CASE WHEN type = 'pemasukan' THEN amount ELSE 0 END) as income")
            ->selectRaw("SUM(CASE WHEN type = 'pengeluaran' THEN amount ELSE 0 END) as expense")
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->keyBy('period');

        $chartData = collect();
        $cursor = Carbon::parse($filters['start_date'])->startOfMonth();
        $lastMonth = Carbon::parse($filters['end_date'])->startOfMonth();

        while ($cursor->lessThanOrEqualTo($lastMonth)) {
            $period = $cursor->format('Y-m');
            $row = $monthlyRows->get($period);

            $chartData->push([
                'period' => $period,
                'label' => $cursor->format('M Y'),
                'income' => (float) ($row->income ?? 0),
                'expense' => (float) ($row->expense ?? 0),
            ]);

            $cursor->addMonth();
        }

        $chartMax = max(
            $chartData->flatMap(fn ($row) => [$row['income'], $row['expense']])->all() ?: [0]
        );

        return view('keuangan.laporan.index', compact(
            'filters',
            'totalIncome',
            'totalExpense',
            'totalTransactions',
            'netAmount',
            'transactions',
            'chartData',
            'chartMax'
        ));
    }

    /**
     * Export laporan ke format Excel 2003 XML (.xls).
     * Format ini dapat dibuka langsung menggunakan Microsoft Excel
     * dan tidak membutuhkan package Composer tambahan.
     */
    public function export(Request $request): Response
    {
        $filters = $this->validatedFilters($request);

        $transactions = $this->filteredTransactionsQuery($filters)
            ->with([
                'creator:id,name',
                'payment.user:id,name',
                'payment.reservation:id,reservation_code,event_date',
            ])
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $totalIncome = $transactions
            ->where('type', 'pemasukan')
            ->sum(fn ($item) => (float) $item->amount);

        $totalExpense = $transactions
            ->where('type', 'pengeluaran')
            ->sum(fn ($item) => (float) $item->amount);

        $xml = $this->buildExcelXml(
            $transactions,
            $filters,
            (float) $totalIncome,
            (float) $totalExpense
        );

        $filename = sprintf(
            'laporan-keuangan-%s-sampai-%s.xls',
            str_replace('-', '', $filters['start_date']),
            str_replace('-', '', $filters['end_date'])
        );

        return response($xml, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'type' => ['nullable', 'in:pemasukan,pengeluaran'],
            'search' => ['nullable', 'string', 'max:100'],
        ], [
            'end_date.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.',
            'type.in' => 'Jenis transaksi tidak valid.',
        ]);

        $defaultStart = now('Asia/Jakarta')->startOfMonth();
        $defaultEnd = now('Asia/Jakarta')->endOfMonth();

        $start = isset($validated['start_date'])
            ? Carbon::parse($validated['start_date'], 'Asia/Jakarta')->startOfDay()
            : $defaultStart;

        $end = isset($validated['end_date'])
            ? Carbon::parse($validated['end_date'], 'Asia/Jakarta')->endOfDay()
            : $defaultEnd;

        return [
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'type' => $validated['type'] ?? '',
            'search' => trim($validated['search'] ?? ''),
        ];
    }

    private function periodQuery(array $filters)
    {
        return FinancialTransaction::query()->whereBetween('transaction_date', [
            $filters['start_date'],
            $filters['end_date'],
        ]);
    }

    private function filteredTransactionsQuery(array $filters)
    {
        return $this->periodQuery($filters)
            ->when($filters['type'], function ($query, $type) {
                $query->where('type', $type);
            })
            ->when($filters['search'], function ($query, $search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('category', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('creator', function ($creatorQuery) use ($search) {
                            $creatorQuery->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('payment.user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('payment.reservation', function ($reservationQuery) use ($search) {
                            $reservationQuery->where('reservation_code', 'like', "%{$search}%");
                        });
                });
            });
    }

    private function buildExcelXml(
        Collection $transactions,
        array $filters,
        float $totalIncome,
        float $totalExpense
    ): string {
        $namespace = 'urn:schemas-microsoft-com:office:spreadsheet';
        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<Workbook xmlns="' . $namespace . '" xmlns:ss="' . $namespace . '"';
        $xml .= ' xmlns:x="urn:schemas-microsoft-com:office:excel">';
        $xml .= '<Styles>';
        $xml .= '<Style ss:ID="Title"><Font ss:Bold="1" ss:Size="16" ss:Color="#1D3B31"/></Style>';
        $xml .= '<Style ss:ID="Subtitle"><Font ss:Color="#756A60" ss:Size="10"/></Style>';
        $xml .= '<Style ss:ID="Header"><Font ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#1D3B31" ss:Pattern="Solid"/></Style>';
        $xml .= '<Style ss:ID="Currency"><NumberFormat ss:Format="&quot;Rp&quot; #,##0.00"/></Style>';
        $xml .= '<Style ss:ID="Total"><Font ss:Bold="1" ss:Color="#1D3B31"/><Interior ss:Color="#F3EEE5" ss:Pattern="Solid"/></Style>';
        $xml .= '</Styles>';
        $xml .= '<Worksheet ss:Name="Laporan Keuangan"><Table>';

        $xml .= '<Column ss:Width="45"/><Column ss:Width="95"/><Column ss:Width="95"/>';
        $xml .= '<Column ss:Width="120"/><Column ss:Width="260"/><Column ss:Width="125"/>';
        $xml .= '<Column ss:Width="155"/><Column ss:Width="120"/><Column ss:Width="140"/><Column ss:Width="130"/>';

        $xml .= '<Row><Cell ss:StyleID="Title" ss:MergeAcross="9"><Data ss:Type="String">LAPORAN KEUANGAN LOKI DECORATION</Data></Cell></Row>';
        $xml .= '<Row><Cell ss:StyleID="Subtitle" ss:MergeAcross="9"><Data ss:Type="String">Periode: ' . $this->xmlEscape($filters['start_date']) . ' sampai ' . $this->xmlEscape($filters['end_date']) . '</Data></Cell></Row>';
        $xml .= '<Row/>';
        $xml .= '<Row>' . $this->xmlStringCell('Total Pemasukan', 'Total') . $this->xmlNumberCell($totalIncome, 'Total') . '</Row>';
        $xml .= '<Row>' . $this->xmlStringCell('Total Pengeluaran', 'Total') . $this->xmlNumberCell($totalExpense, 'Total') . '</Row>';
        $xml .= '<Row>' . $this->xmlStringCell('Selisih', 'Total') . $this->xmlNumberCell($totalIncome - $totalExpense, 'Total') . '</Row>';
        $xml .= '<Row/>';

        $headers = [
            'No', 'Tanggal', 'Jenis', 'Kategori', 'Keterangan',
            'Referensi Pembayaran', 'Pelanggan', 'Nominal',
            'Saldo Setelah Transaksi', 'Dicatat Oleh',
        ];
        $xml .= '<Row>';
        foreach ($headers as $header) {
            $xml .= $this->xmlStringCell($header, 'Header');
        }
        $xml .= '</Row>';

        foreach ($transactions as $index => $transaction) {
            $payment = $transaction->payment;
            $reservation = $payment?->reservation;
            $customerName = $payment?->user?->name ?? '-';
            $reference = $reservation?->reservation_code ?? ($payment ? 'PAY-' . $payment->id : '-');
            $date = $transaction->transaction_date?->format('Y-m-d') ?? '';

            $xml .= '<Row>';
            $xml .= $this->xmlNumberCell($index + 1);
            $xml .= $this->xmlStringCell($date);
            $xml .= $this->xmlStringCell(ucfirst($transaction->type));
            $xml .= $this->xmlStringCell($transaction->category);
            $xml .= $this->xmlStringCell($transaction->description ?? '-');
            $xml .= $this->xmlStringCell($reference);
            $xml .= $this->xmlStringCell($customerName);
            $xml .= $this->xmlNumberCell((float) $transaction->amount, 'Currency');
            $xml .= $this->xmlNumberCell((float) $transaction->balance_after, 'Currency');
            $xml .= $this->xmlStringCell($transaction->creator?->name ?? '-');
            $xml .= '</Row>';
        }

        $xml .= '</Table><WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">';
        $xml .= '<ProtectObjects>False</ProtectObjects><ProtectScenarios>False</ProtectScenarios>';
        $xml .= '</WorksheetOptions></Worksheet></Workbook>';

        return $xml;
    }

    private function xmlStringCell(?string $value, ?string $style = null): string
    {
        $styleAttribute = $style ? ' ss:StyleID="' . $style . '"' : '';
        return '<Cell' . $styleAttribute . '><Data ss:Type="String">'
            . $this->xmlEscape($value ?? '')
            . '</Data></Cell>';
    }

    private function xmlNumberCell(float|int $value, ?string $style = null): string
    {
        $styleAttribute = $style ? ' ss:StyleID="' . $style . '"' : '';
        return '<Cell' . $styleAttribute . '><Data ss:Type="Number">'
            . number_format((float) $value, 2, '.', '')
            . '</Data></Cell>';
    }

    private function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
