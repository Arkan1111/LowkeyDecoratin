<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ReviewController extends Controller
{
    /**
     * Show the review form for a completed reservation.
     */
    public function create(Reservation $reservation)
    {
        // Check if user owns this reservation
        if ($reservation->user_id !== Auth::id()) {
            abort(403);
        }

        // Check if reservation is completed (selesai)
        if ($reservation->status !== 'selesai') {
            return redirect()->route('customer.reservations.show', $reservation)
                ->with('error', 'Ulasan hanya bisa diberikan setelah acara selesai.');
        }

        // Check if review already exists
        if ($reservation->reviews()->where('user_id', Auth::id())->exists()) {
            return redirect()->route('customer.reservations.show', $reservation)
                ->with('error', 'Anda sudah memberikan ulasan untuk reservasi ini.');
        }

        return view('customer.reviews.create', compact('reservation'));
    }

    /**
     * Store a new review.
     */
    public function store(Request $request, Reservation $reservation)
    {
        // Check if user owns this reservation
        if ($reservation->user_id !== Auth::id()) {
            abort(403);
        }

        // Check if reservation is completed
        if ($reservation->status !== 'selesai') {
            return back()->with('error', 'Ulasan hanya bisa diberikan setelah acara selesai.');
        }

        // Check if review already exists
        if ($reservation->reviews()->where('user_id', Auth::id())->exists()) {
            return back()->with('error', 'Anda sudah memberikan ulasan untuk reservasi ini.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'images.*' => ['nullable', 'image', 'max:5120'], // 5MB max per image
        ]);

        // Handle image uploads
        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('reviews', 'public');
                $imagePaths[] = $path;
            }
        }

        Review::create([
            'user_id' => Auth::id(),
            'reservation_id' => $reservation->id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
            'images' => $imagePaths ?: null,
            'is_approved' => false,
        ]);

        return redirect()->route('customer.reservations.show', $reservation)
            ->with('success', 'Ulasan Anda telah dikirim dan akan ditampilkan setelah diverifikasi admin.');
    }

    /**
     * Display approved reviews for a reservation.
     */
    public function show(Reservation $reservation)
    {
        $reviews = $reservation->approvedReviews()
            ->with('user')
            ->latest()
            ->paginate(10);

        return view('customer.reviews.show', compact('reservation', 'reviews'));
    }

    /**
     * Admin: List all pending reviews.
     */
    public function adminIndex(Request $request)
    {
        $query = Review::with(['user', 'reservation'])
            ->pending()
            ->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            })->orWhereHas('reservation', function ($q) use ($search) {
                $q->where('reservation_code', 'like', "%{$search}%");
            });
        }

        $reviews = $query->paginate(20)->withQueryString();

        return view('admin.reviews.index', compact('reviews'));
    }

    /**
     * Admin: Approve a review.
     */
    public function approve(Review $review)
    {
        $review->update([
            'is_approved' => true,
            'approved_at' => now(),
            'approved_by' => Auth::id(),
        ]);

        return back()->with('success', 'Ulasan berhasil disetujui dan dipublikasikan.');
    }

    /**
     * Admin: Reject a review.
     */
    public function reject(Review $review)
    {
        // Delete uploaded images
        if ($review->images) {
            foreach ($review->images as $imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
        }

        $review->delete();

        return back()->with('success', 'Ulasan ditolak dan dihapus.');
    }
}