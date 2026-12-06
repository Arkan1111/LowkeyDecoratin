<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\CustomerQuotaController;
use App\Models\Inspiration;
use App\Models\Package;
use App\Models\Reservation;
use App\Models\ReservationDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ReservationController extends Controller
{
    /**
     * Halaman riwayat & cek status reservasi milik customer yang sedang login.
     */
    public function index(Request $request)
    {
        $userId = Auth::id();

        $query = Reservation::with(['details.package', 'payments'])
            ->where('user_id', $userId)
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('reservation_code', 'like', "%{$search}%")
                    ->orWhere('venue_name', 'like', "%{$search}%")
                    ->orWhere('venue_address', 'like', "%{$search}%");
            });
        }

        $reservations = $query->paginate(8)->withQueryString();

        $allUserReservations = Reservation::where('user_id', $userId)->get();
        $stats = [
            'total' => $allUserReservations->count(),
            'menunggu' => $allUserReservations->whereIn('status', ['menunggu', 'diterima'])->count(),
            'aktif' => $allUserReservations->whereIn('status', ['dp_dibayar', 'lunas', 'pengerjaan'])->count(),
            'selesai' => $allUserReservations->where('status', 'selesai')->count(),
        ];

        return view('customer.reservations.index', compact('reservations', 'stats'));
    }

    /**
     * Halaman form reservasi online customer.
     */
    public function create(Request $request)
    {
        $packages = Package::with('category')
            ->where('is_active', true)
            ->where('type', 'package')
            ->orderBy('price')
            ->get();

        $addons = Package::with('category')
            ->where('is_active', true)
            ->where('type', 'addon')
            ->orderBy('price')
            ->get();

        $selectedPackage = null;
        if ($request->filled('paket')) {
            $selectedPackage = $packages->firstWhere('slug', $request->paket)
                ?? $packages->firstWhere('id', $request->paket);
        }

        $selectedInspiration = null;
        if ($request->filled('inspirasi')) {
            $selectedInspiration = Inspiration::with('package')
                ->where('slug', $request->inspirasi)
                ->first();

            if ($selectedInspiration && !$selectedPackage && $selectedInspiration->package_id) {
                $selectedPackage = $packages->firstWhere('id', $selectedInspiration->package_id);
            }
        }

        $prefilledDate = $request->filled('tanggal') ? $request->tanggal : '';
        $prefilledNotes = '';

        if ($selectedInspiration) {
            $prefilledNotes = "Referensi Inspirasi: {$selectedInspiration->title}";
            if ($selectedInspiration->venue_type) {
                $prefilledNotes .= " ({$selectedInspiration->venue_type})";
            }
        } elseif ($request->filled('jenis_acara') || $request->filled('kota')) {
            $parts = [];
            if ($request->filled('jenis_acara')) {
                $parts[] = "Jenis Acara: {$request->jenis_acara}";
            }
            if ($request->filled('kota')) {
                $parts[] = "Kota Lokasi: {$request->kota}";
            }
            $prefilledNotes = implode(' • ', $parts);
        }

        $bookedDates = Reservation::whereDate('event_date', '>=', today())
            ->where('status', '!=', 'dibatalkan')
            ->selectRaw('DATE(event_date) as event_day, COUNT(*) as total')
            ->groupBy('event_day')
            ->having('total', '>=', CustomerQuotaController::DAILY_QUOTA)
            ->pluck('event_day')
            ->toArray();

        return view('customer.reservations.create', compact(
            'packages',
            'addons',
            'selectedPackage',
            'selectedInspiration',
            'prefilledDate',
            'prefilledNotes',
            'bookedDates'
        ));
    }

    /**
     * Menyimpan reservasi baru dari customer dalam DB transaction.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'package_id' => [
                'required',
                Rule::exists('packages', 'id')->where(function ($query) {
                    $query->where('is_active', true)->where('type', 'package');
                }),
            ],
            'addon_ids' => ['nullable', 'array'],
            'addon_ids.*' => [
                'integer',
                Rule::exists('packages', 'id')->where(function ($query) {
                    $query->where('is_active', true)->where('type', 'addon');
                }),
            ],
            'event_date' => ['required', 'date', 'after_or_equal:today'],
            'event_time' => ['nullable', 'date_format:H:i'],
            'venue_name' => ['required', 'string', 'max:255'],
            'venue_address' => ['required', 'string', 'max:1000'],
            'concept_notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'package_id.required' => 'Silakan pilih paket dekorasi utama.',
            'package_id.exists' => 'Paket dekorasi yang dipilih tidak tersedia.',
            'event_date.required' => 'Tanggal acara wajib diisi.',
            'event_date.after_or_equal' => 'Tanggal acara minimal hari ini atau setelahnya.',
            'event_time.date_format' => 'Format jam acara harus HH:MM (contoh: 10:00).',
            'venue_name.required' => 'Nama gedung atau lokasi acara wajib diisi.',
            'venue_address.required' => 'Alamat lengkap lokasi acara wajib diisi.',
        ]);

        // Cek ketersediaan kuota tanggal acara
        $existingCount = Reservation::whereDate('event_date', $validated['event_date'])
            ->where('status', '!=', 'dibatalkan')
            ->count();

        if ($existingCount >= CustomerQuotaController::DAILY_QUOTA) {
            return back()
                ->withErrors(['event_date' => 'Kuota dekorasi pada tanggal tersebut sudah penuh. Silakan pilih tanggal lain.'])
                ->withInput();
        }

        $mainPackage = Package::where('id', $validated['package_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $addonIds = array_unique($validated['addon_ids'] ?? []);
        $addons = empty($addonIds)
            ? collect()
            : Package::whereIn('id', $addonIds)->where('is_active', true)->where('type', 'addon')->get();

        $reservation = DB::transaction(function () use ($validated, $mainPackage, $addons) {
            $totalAmount = (float) $mainPackage->price + (float) $addons->sum('price');

            do {
                $reservationCode = 'RSV-' . date('Ymd') . '-' . strtoupper(Str::random(4));
            } while (Reservation::where('reservation_code', $reservationCode)->exists());

            $reservation = Reservation::create([
                'reservation_code' => $reservationCode,
                'user_id' => Auth::id(),
                'event_date' => $validated['event_date'],
                'event_time' => $validated['event_time'] ?? null,
                'venue_name' => trim($validated['venue_name']),
                'venue_address' => trim($validated['venue_address']),
                'concept_notes' => isset($validated['concept_notes']) ? trim($validated['concept_notes']) : null,
                'total_amount' => $totalAmount,
                'status' => 'menunggu',
            ]);

            ReservationDetail::create([
                'reservation_id' => $reservation->id,
                'package_id' => $mainPackage->id,
                'price' => $mainPackage->price,
                'quantity' => 1,
                'subtotal' => $mainPackage->price,
            ]);

            foreach ($addons as $addon) {
                ReservationDetail::create([
                    'reservation_id' => $reservation->id,
                    'package_id' => $addon->id,
                    'price' => $addon->price,
                    'quantity' => 1,
                    'subtotal' => $addon->price,
                ]);
            }

            return $reservation;
        });

        return redirect()
            ->route('customer.reservations.show', $reservation)
            ->with('success', "Reservasi #{$reservation->reservation_code} berhasil dibuat! Anda dapat memantau status atau mengunggah bukti DP di halaman ini.");
    }

    /**
     * Halaman detail reservasi & pembayaran customer.
     */
    public function show(Reservation $reservation)
    {
        abort_if($reservation->user_id !== Auth::id(), 403, 'Anda tidak memiliki akses ke reservasi ini.');

        $reservation->load([
            'details.package.category',
            'payments' => fn ($query) => $query->latest(),
        ]);

        $verifiedPaid = (float) $reservation->payments->where('status', 'valid')->sum('amount');
        $pendingPaid = (float) $reservation->payments->where('status', 'menunggu_verifikasi')->sum('amount');
        $totalAmount = (float) $reservation->total_amount;
        $remainingBalance = max(0, $totalAmount - $verifiedPaid);
        $suggestedDp = $verifiedPaid > 0 ? $remainingBalance : round($totalAmount * 0.5);

        $hasPendingPayment = $reservation->payments->where('status', 'menunggu_verifikasi')->isNotEmpty();

        return view('customer.reservations.show', compact(
            'reservation',
            'verifiedPaid',
            'pendingPaid',
            'remainingBalance',
            'suggestedDp',
            'hasPendingPayment'
        ));
    }

    /**
     * Pembatalan reservasi oleh customer selama status masih menunggu.
     */
    public function cancel(Reservation $reservation)
    {
        abort_if($reservation->user_id !== Auth::id(), 403, 'Anda tidak memiliki akses ke reservasi ini.');

        if ($reservation->status !== 'menunggu') {
            return back()->with('error', 'Reservasi yang sudah diproses tidak dapat dibatalkan langsung. Silakan hubungi admin.');
        }

        if ($reservation->payments()->whereIn('status', ['menunggu_verifikasi', 'valid'])->exists()) {
            return back()->with('error', 'Reservasi dengan pembayaran aktif tidak dapat dibatalkan.');
        }

        $reservation->update(['status' => 'dibatalkan']);

        return redirect()
            ->route('customer.reservations.index')
            ->with('success', "Reservasi #{$reservation->reservation_code} telah dibatalkan.");
    }
}
