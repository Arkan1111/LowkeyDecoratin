<?php

namespace App\Http\Controllers;

use App\Models\PettyCashTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PettyCashController extends Controller
{
    public function index(Request $request)
    {
        $query = PettyCashTransaction::query();

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('transaction_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('transaction_date', '<=', $request->end_date);
        }

        $totalPemasukan = (clone $query)
            ->where('type', 'pemasukan')
            ->sum('amount');

        $totalPengeluaran = (clone $query)
            ->where('type', 'pengeluaran')
            ->sum('amount');

        $saldo = $totalPemasukan - $totalPengeluaran;

        $transactions = $query
            ->latest('transaction_date')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('keuangan.petty-cash', compact(
            'totalPemasukan',
            'totalPengeluaran',
            'saldo',
            'transactions'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:pemasukan,pengeluaran'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:1'],
            'transaction_date' => ['required', 'date'],
        ]);

        $data['transaction_code'] = 'PC-' . strtoupper(Str::random(8));

        PettyCashTransaction::create($data);

        return redirect()->route('keuangan.petty-cash')
            ->with('success', 'Transaksi kas kecil berhasil ditambahkan.');
    }

    public function update(Request $request, PettyCashTransaction $pettyCash)
    {
        $data = $request->validate([
            'type' => ['required', 'in:pemasukan,pengeluaran'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:1'],
            'transaction_date' => ['required', 'date'],
        ]);

        $pettyCash->update($data);

        return redirect()->route('keuangan.petty-cash')
            ->with('success', 'Transaksi kas kecil berhasil diperbarui.');
    }

    public function destroy(PettyCashTransaction $pettyCash)
    {
        $pettyCash->delete();

        return redirect()->route('keuangan.petty-cash')
            ->with('success', 'Transaksi kas kecil berhasil dihapus.');
    }
}