@extends('admin.layouts.app')

@section('title', 'Mengelola Data Kategori')

@section('content')
<section class="admin-page-heading admin-heading-with-action">
    <div class="admin-heading-accent"></div>
    <div class="admin-heading-copy">
        <p class="admin-eyebrow">MANAJEMEN LAYANAN / KATEGORI TEMA</p>
        <h1>Mengelola Data Kategori</h1>
        <p class="admin-page-subtitle">Atur kategori tema dekorasi untuk pengelompokan paket layanan dan galeri inspirasi.</p>
    </div>
    <button type="button" class="admin-primary-button" onclick="openCategoryModal()">＋ Tambah Kategori</button>
</section>

@if(session('success'))
<div style="background: #e6f4ea; border-left: 4px solid #34a853; color: #137333; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-weight: 500;">
    ✓ {{ session('success') }}
</div>
@endif

@if(session('error'))
<div style="background: #fce8e6; border-left: 4px solid #ea4335; color: #c5221f; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-weight: 500;">
    ✕ {{ session('error') }}
</div>
@endif

@if($errors->any())
<div style="background: #fce8e6; border-left: 4px solid #ea4335; color: #c5221f; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px;">
    <strong>Gagal menyimpan data:</strong>
    <ul style="margin: 6px 0 0 20px;">
        @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
        @endforeach
    </ul>
</div>
@endif

<section class="admin-panel admin-feature-panel">
    <div class="admin-panel-heading admin-feature-heading">
        <div class="admin-panel-title-wrap">
            <span class="admin-panel-icon">◈</span>
            <h2>Daftar Kategori ({{ $totalCategories }})</h2>
        </div>
    </div>

    <div class="admin-feature-toolbar">
        <form action="{{ route('admin.categories') }}" method="GET" class="admin-search-inline">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau deskripsi kategori...">
            <button type="submit" class="admin-secondary-button">Cari</button>
        </form>
    </div>

    <div class="admin-table-wrap">
        <table class="admin-reservation-table">
            <thead>
                <tr>
                    <th>Nama Kategori</th>
                    <th>Slug</th>
                    <th>Deskripsi</th>
                    <th>Paket</th>
                    <th>Inspirasi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td><strong>{{ $category->name }}</strong></td>
                        <td><code>{{ $category->slug }}</code></td>
                        <td>{{ $category->description ?? '-' }}</td>
                        <td>{{ $category->packages_count }}</td>
                        <td>{{ $category->inspirations_count }}</td>
                        <td class="admin-actions-cell">
                            <button type="button" class="admin-row-action" onclick='editCategory(@json($category))'>Edit</button>
                            <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" style="display:inline;" onsubmit="return confirm('Hapus kategori {{ $category->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="admin-row-action danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 30px; color: #777;">
                            Belum ada data kategori.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $categories->links() }}
    </div>
</section>

<div class="admin-modal" id="categoryModal" aria-hidden="true">
    <div class="admin-modal-backdrop" onclick="closeCategoryModal()"></div>
    <div class="admin-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="categoryModalTitle">
        <div class="admin-modal-heading">
            <div>
                <p class="admin-eyebrow">FORM KATEGORI</p>
                <h2 id="categoryModalTitle">Tambah Kategori</h2>
            </div>
            <button type="button" class="admin-modal-close" onclick="closeCategoryModal()" aria-label="Tutup">×</button>
        </div>

        <form id="categoryForm" action="{{ route('admin.categories.store') }}" method="POST" class="admin-demo-form">
            @csrf
            <div id="categoryMethodContainer"></div>

            <label>
                Nama Kategori
                <input type="text" name="name" id="catName" placeholder="Contoh: Garden Wedding" required>
            </label>

            <label>
                Deskripsi (Opsional)
                <textarea name="description" id="catDescription" rows="3" placeholder="Keterangan singkat kategori tema"></textarea>
            </label>

            <div class="admin-modal-actions" style="margin-top: 15px;">
                <button type="button" class="admin-secondary-button" onclick="closeCategoryModal()">Batal</button>
                <button type="submit" class="admin-primary-button" id="catSubmitBtn">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCategoryModal() {
    document.getElementById('categoryModalTitle').innerText = 'Tambah Kategori';
    document.getElementById('categoryForm').action = "{{ route('admin.categories.store') }}";
    document.getElementById('categoryMethodContainer').innerHTML = '';
    document.getElementById('catSubmitBtn').innerText = 'Simpan Kategori';
    document.getElementById('categoryForm').reset();

    const modal = document.getElementById('categoryModal');
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
}

function closeCategoryModal() {
    const modal = document.getElementById('categoryModal');
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
}

function editCategory(cat) {
    document.getElementById('categoryModalTitle').innerText = 'Edit ' + cat.name;
    document.getElementById('categoryForm').action = "/admin/kategori/" + cat.id;
    document.getElementById('categoryMethodContainer').innerHTML = '@method("PUT")';
    document.getElementById('catSubmitBtn').innerText = 'Perbarui Kategori';
    document.getElementById('catName').value = cat.name;
    document.getElementById('catDescription').value = cat.description || '';

    const modal = document.getElementById('categoryModal');
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
}
</script>
@endsection
