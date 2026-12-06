<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Inspiration;
use App\Models\Package;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    /**
     * Halaman katalog paket dekorasi dan add-on layanan untuk customer.
     */
    public function packages(Request $request)
    {
        $categories = Category::orderBy('name')->get();

        $query = Package::with(['category', 'images'])
            ->where('is_active', true)
            ->where('type', 'package');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('tagline', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $categorySlug = $request->category;
            $query->whereHas('category', function ($q) use ($categorySlug) {
                $q->where('slug', $categorySlug);
            });
        }

        $packages = $query->orderBy('price')->get();

        $addons = Package::with(['category', 'images'])
            ->where('is_active', true)
            ->where('type', 'addon')
            ->orderBy('price')
            ->get();

        return view('customer.packages.index', compact('packages', 'addons', 'categories'));
    }

    /**
     * Halaman detail paket dekorasi.
     */
    public function showPackage(string $slug)
    {
        $package = Package::with(['category', 'images'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $addons = Package::where('is_active', true)
            ->where('type', 'addon')
            ->orderBy('price')
            ->get();

        $relatedPackages = Package::with('category')
            ->where('is_active', true)
            ->where('type', 'package')
            ->where('id', '!=', $package->id)
            ->orderBy('price')
            ->take(3)
            ->get();

        return view('customer.packages.show', compact('package', 'addons', 'relatedPackages'));
    }

    /**
     * Halaman daftar Inspiration Board untuk customer.
     */
    public function inspirations(Request $request)
    {
        $categories = Category::orderBy('name')->get();

        $query = Inspiration::with(['category', 'package'])->latest();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('venue_type', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $categorySlug = $request->category;
            $query->whereHas('category', function ($q) use ($categorySlug) {
                $q->where('slug', $categorySlug);
            });
        }

        $inspirations = $query->paginate(9)->withQueryString();

        return view('customer.inspirations.index', compact('inspirations', 'categories'));
    }

    /**
     * Halaman detail inspirasi dekorasi.
     */
    public function showInspiration(string $slug)
    {
        $inspiration = Inspiration::with(['category', 'package'])
            ->where('slug', $slug)
            ->firstOrFail();

        $relatedInspirations = Inspiration::with('category')
            ->where('id', '!=', $inspiration->id)
            ->when($inspiration->category_id, function ($q) use ($inspiration) {
                $q->where('category_id', $inspiration->category_id);
            })
            ->latest()
            ->take(3)
            ->get();

        return view('customer.inspirations.show', compact('inspiration', 'relatedInspirations'));
    }
}
