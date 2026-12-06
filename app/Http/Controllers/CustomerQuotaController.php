<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use Illuminate\Http\Request;

class CustomerQuotaController extends Controller
{
    public const DAILY_QUOTA = 3;

    public function index(Request $request)
    {
        $hasSearch = $request->hasAny(['jenis_acara', 'tanggal', 'kota']);

        if ($hasSearch) {
            $validated = $request->validate([
                'jenis_acara' => [
                    'required',
                    'in:Pernikahan,Lamaran,Khitan & Sunatan,Acara Lainnya',
                ],
                'tanggal' => [
                    'required',
                    'date_format:Y-m-d',
                    'after_or_equal:today',
                ],
                'kota' => [
                    'required',
                    'in:Jakarta,Bekasi,Karawang,Depok,Bandung',
                ],
            ]);
        } else {
            $validated = [
                'jenis_acara' => 'Pernikahan',
                'tanggal' => now()->addDays(7)->toDateString(),
                'kota' => 'Jakarta',
            ];
        }

        // Hitung jumlah reservasi aktif per tanggal dari database
        $bookedCounts = Reservation::whereDate('event_date', '>=', today())
            ->where('status', '!=', 'dibatalkan')
            ->selectRaw('DATE(event_date) as event_day, COUNT(*) as total')
            ->groupBy('event_day')
            ->pluck('total', 'event_day')
            ->toArray();

        return view('customer.sections.customer-kuota', [
            'jenisAcara' => $validated['jenis_acara'],
            'tanggal' => $validated['tanggal'],
            'kota' => $validated['kota'],
            'bookedCounts' => $bookedCounts,
            'dailyQuota' => self::DAILY_QUOTA,
        ]);
    }
}
