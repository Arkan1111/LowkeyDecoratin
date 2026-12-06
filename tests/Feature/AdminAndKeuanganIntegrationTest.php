<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Inspiration;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PettyCashTransaction;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAndKeuanganIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_crud_modules_and_dashboard_work(): void
    {
        Storage::fake('public');
        $this->seed();

        $admin = User::where('email', 'admin@lowkey.test')->firstOrFail();

        // Dashboard admin
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        // CRUD Kategori
        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Rustic Garden',
            'description' => 'Dekorasi kayu dan floral alam.',
        ])->assertRedirect(route('admin.categories'));

        $category = Category::where('name', 'Rustic Garden')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.categories.update', $category), [
            'name' => 'Rustic Botanical',
            'description' => 'Updated desc',
        ])->assertRedirect(route('admin.categories'));

        // CRUD Paket dengan upload gambar
        $this->actingAs($admin)->post(route('admin.packages.store'), [
            'type' => 'package',
            'name' => 'Paket Platinum',
            'category_id' => $category->id,
            'price' => 4500000,
            'normal_price' => 5000000,
            'tagline' => 'Grand Luxury',
            'features' => "Panggung 8m\nFull Fresh Flower",
            'description' => 'Paket termewah.',
            'is_active' => 1,
            'image' => UploadedFile::fake()->image('platinum.jpg'),
        ])->assertRedirect(route('admin.packages'));

        $platinum = Package::where('name', 'Paket Platinum')->firstOrFail();
        $this->assertCount(1, $platinum->images);
        Storage::disk('public')->assertExists($platinum->images->first()->image_path);

        // Kategori yang masih dipakai paket tidak bisa dihapus
        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))
            ->assertSessionHas('error');

        // CRUD Portofolio / Inspirasi
        $this->actingAs($admin)->post(route('admin.portfolio.store'), [
            'title' => 'Botanical Glasshouse',
            'category_id' => $category->id,
            'package_id' => $platinum->id,
            'venue_type' => 'Glasshouse',
            'guest_capacity' => '300 Tamu',
            'description' => 'Dekorasi rumah kaca.',
            'is_featured' => 1,
            'image' => UploadedFile::fake()->image('glasshouse.jpg'),
        ])->assertRedirect(route('admin.portfolio'));

        $inspiration = Inspiration::where('title', 'Botanical Glasshouse')->firstOrFail();
        Storage::disk('public')->assertExists($inspiration->image_path);

        // Update status reservasi oleh admin
        $reservation = Reservation::firstOrFail();
        $this->actingAs($admin)->patch(route('admin.reservations.update-status', $reservation), [
            'status' => 'diterima',
        ])->assertRedirect(route('admin.reservations'));

        $this->assertEquals('diterima', $reservation->fresh()->status);

        // Laporan reservasi CSV
        $this->actingAs($admin)->get(route('admin.reservations.export'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // CRUD Pengguna oleh admin
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Pengguna Baru',
            'email' => 'baru@lowkey.test',
            'role' => 'Customer',
            'status' => 'Aktif',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertRedirect(route('admin.users'));

        $this->assertDatabaseHas('users', [
            'email' => 'baru@lowkey.test',
            'role' => 'customer',
        ]);
    }

    public function test_end_to_end_payment_verification_updates_reservation_and_finance(): void
    {
        Storage::fake('public');
        $this->seed();

        $customer = User::where('email', 'customer@lowkey.test')->firstOrFail();
        $admin = User::where('email', 'admin@lowkey.test')->firstOrFail();
        $keuangan = User::where('email', 'keuangan@lowkey.test')->firstOrFail();
        $bronze = Package::where('slug', 'paket-bronze')->firstOrFail();

        // 1. Customer membuat reservasi
        $this->actingAs($customer)->post(route('customer.reservations.store'), [
            'package_id' => $bronze->id,
            'event_date' => now()->addDays(25)->toDateString(),
            'event_time' => '09:00',
            'venue_name' => 'Aula Harmoni',
            'venue_address' => 'Jl. Harmoni No. 88',
            'concept_notes' => 'Tema Pastel',
        ]);

        $reservation = Reservation::where('venue_name', 'Aula Harmoni')->firstOrFail();

        // 2. Admin menyetujui reservasi
        $this->actingAs($admin)->patch(route('admin.reservations.update-status', $reservation), [
            'status' => 'diterima',
        ]);

        // 3. Customer unggah bukti DP (kurang jelas -> ditolak dulu)
        $this->actingAs($customer)->post(route('customer.reservations.payments.store', $reservation), [
            'payment_type' => 'dp',
            'amount' => 400000,
            'bank_name' => 'BCA',
            'sender_name' => 'Rizky',
            'proof_image' => UploadedFile::fake()->image('blur.jpg'),
        ]);

        $rejectedPayment = $reservation->payments()->firstOrFail();

        $this->actingAs($keuangan)->put(route('keuangan.pembayaran.reservation.reject', $rejectedPayment), [
            'rejection_reason' => 'Foto bukti transfer buram.',
        ])->assertSessionHas('success');

        $this->assertEquals('ditolak', $rejectedPayment->fresh()->status);

        // 4. Customer unggah ulang bukti DP -> disetujui keuangan
        $this->actingAs($customer)->post(route('customer.reservations.payments.store', $reservation), [
            'payment_type' => 'dp',
            'amount' => 400000,
            'bank_name' => 'BCA',
            'sender_name' => 'Rizky',
            'proof_image' => UploadedFile::fake()->image('dp-clear.jpg'),
        ]);

        $dpPayment = Payment::where('reservation_id', $reservation->id)
            ->where('status', 'menunggu_verifikasi')
            ->firstOrFail();

        $this->actingAs($keuangan)->put(route('keuangan.pembayaran.reservation.approve', $dpPayment))
            ->assertSessionHas('success');

        $this->assertEquals('valid', $dpPayment->fresh()->status);
        $this->assertEquals('dp_dibayar', $reservation->fresh()->status);
        $this->assertDatabaseHas('financial_transactions', [
            'payment_id' => $dpPayment->id,
            'type' => 'pemasukan',
            'amount' => 400000,
        ]);
        $this->assertDatabaseHas('transactions', [
            'type' => 'pemasukan',
            'amount' => 400000,
        ]);

        // 5. Customer lunasi sisa pembayaran -> disetujui keuangan -> status reservasi lunas
        $this->actingAs($customer)->post(route('customer.reservations.payments.store', $reservation), [
            'payment_type' => 'pelunasan',
            'amount' => 400000,
            'bank_name' => 'Mandiri',
            'sender_name' => 'Rizky',
            'proof_image' => UploadedFile::fake()->image('lunas.jpg'),
        ]);

        $finalPayment = Payment::where('reservation_id', $reservation->id)
            ->where('status', 'menunggu_verifikasi')
            ->firstOrFail();

        $this->actingAs($keuangan)->put(route('keuangan.pembayaran.reservation.approve', $finalPayment));

        $this->assertEquals('lunas', $reservation->fresh()->status);

        // 6. Admin update pengerjaan -> selesai
        $this->actingAs($admin)->patch(route('admin.reservations.update-status', $reservation), [
            'status' => 'pengerjaan',
        ]);
        $this->actingAs($admin)->patch(route('admin.reservations.update-status', $reservation), [
            'status' => 'selesai',
        ]);
        $this->assertEquals('selesai', $reservation->fresh()->status);

        // 7. Keuangan dashboard, laporan, & petty cash
        $this->actingAs($keuangan)->get(route('keuangan.dashboard'))
            ->assertOk()
            ->assertSee('800.000');

        $this->actingAs($keuangan)->get(route('keuangan.laporan'))->assertOk();

        $this->actingAs($keuangan)->post(route('keuangan.petty-cash.store'), [
            'type' => 'pengeluaran',
            'category' => 'Bunga',
            'description' => 'Pembelian bunga segar',
            'amount' => 150000,
            'transaction_date' => now()->toDateString(),
        ])->assertRedirect(route('keuangan.petty-cash'));

        $this->assertDatabaseHas('petty_cash_transactions', [
            'description' => 'Pembelian bunga segar',
            'amount' => 150000,
        ]);

        $pc = PettyCashTransaction::firstOrFail();
        $this->actingAs($keuangan)->get(route('keuangan.petty-cash'))->assertOk()->assertSee($pc->description);
    }
}
