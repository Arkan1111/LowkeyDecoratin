<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    /**
     * Menampilkan daftar kategori tema & layanan dekorasi.
     */
    public function index(Request $request)
    {
        $query = Category::withCount(['packages', 'inspirations'])->latest();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $categories = $query->paginate(10)->withQueryString();
        $totalCategories = Category::count();

        return view('admin.categories.index', compact('categories', 'totalCategories'));
    }

    /**
     * Menyimpan kategori baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:categories,name'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori sudah terdaftar.',
        ]);

        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug;
        $counter = 1;
        while (Category::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        Category::create([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
        ]);

        return redirect()->route('admin.categories')
            ->with('success', "Kategori '{$validated['name']}' berhasil ditambahkan.");
    }

    /**
     * Memperbarui kategori.
     */
    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:categories,name,' . $category->id],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori sudah digunakan kategori lain.',
        ]);

        if ($category->name !== trim($validated['name'])) {
            $baseSlug = Str::slug($validated['name']);
            $slug = $baseSlug;
            $counter = 1;
            while (Category::where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }
            $category->slug = $slug;
        }

        $category->update([
            'name' => trim($validated['name']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
        ]);

        return redirect()->route('admin.categories')
            ->with('success', "Kategori '{$category->name}' berhasil diperbarui.");
    }

    /**
     * Menghapus kategori jika belum dipakai paket atau inspirasi.
     */
    public function destroy(Category $category)
    {
        if ($category->packages()->exists() || $category->inspirations()->exists()) {
            return redirect()->route('admin.categories')
                ->with('error', "Kategori '{$category->name}' tidak dapat dihapus karena masih digunakan oleh paket atau inspirasi.");
        }

        $name = $category->name;
        $category->delete();

        return redirect()->route('admin.categories')
            ->with('success', "Kategori '{$name}' berhasil dihapus.");
    }
}
