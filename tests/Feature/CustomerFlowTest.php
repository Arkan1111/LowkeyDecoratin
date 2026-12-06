<?php

namespace Tests\Feature;

use App\Http\Controllers\CustomerQuotaController;
use App\Models\Category;
use App\Models\Inspiration;
use App\Models\Package;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_and_public_catalog_and_inspiration_pages_work(): void
    {
        $this->seed();

        $this->assertDatabaseHas('users', ['email' => 'customer@lowkey.test', 'role' => 'customer']);
        $this->assertDatabaseHas('users', ['email' => 'admin@lowkey.test', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'keuangan@lowkey.test', 'role' => 'keuangan']);
        $this->assertDatabaseHas('packages', ['slug' => 'paket-bronze', 'is_active' => true]);

        $inactivePkg = Package::create([
            'category_id' => Category::first()->id,
            'type' => 'package',
            'name' => 'Paket Nonaktif',
            'slug' => 'paket-nonaktif',
            'price' => 500000,
            'is_active' => false,
        ]);

        $inspiration = Inspiration::create([
            'category_id' => Category::first()->id,
            'package_id' => Package::where('slug', 'paket-bronze')->first()->id,
            'title' => 'Garden Ivory Dream',
            'slug' => 'garden-ivory-dream',
            'venue_type' => 'Outdoor Garden',
            'guest_capacity' => '200 Tamu',
            'image_path' => 'portfolio/sample.jpg',
            'description' => 'Konsep taman hijau dan bunga putih.',
            'is_featured' => true,
        ]);

        // Beranda
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Paket Bronze')
            ->assertSee('Garden Ivory Dream');

        // Katalog Paket + filter & pencarian
        $this->get(route('customer.packages'))
            ->assertOk()
            ->assertSee('Paket Bronze')
            ->assertSee('Standing Flower')
            ->assertDontSee('Paket Nonaktif');

        $this->get(route('customer.packages', ['search' => 'Silver', 'category' => 'wedding']))
            ->assertOk()
            ->assertSee('Paket Silver')
            ->assertDontSee('Paket Bronze');

        // Detail paket aktif & nonaktif
        $this->get(route('customer.packages.show', 'paket-bronze'))
            ->assertOk()
            ->assertSee('Paket Bronze');

        $this->get(route('customer.packages.show', $inactivePkg->slug))
            ->assertNotFound();

        // Inspiration Board & Detail
        $this->get(route('customer.inspirations', ['search' => 'Garden']))
            ->assertOk()
            ->assertSee('Garden Ivory Dream');

        $this->get(route('customer.inspirations.show', $inspiration->slug))
            ->assertOk()
            ->assertSee('Pesan dari Inspirasi Ini');
    }

    public function test_customer_quota_reservation_history_cancel_and_payment_upload(): void
    {
        Storage::fake('public');
        $this->seed();

        $customer = User::where('email', 'customer@lowkey.test')->firstOrFail();
        $otherCustomer = User::create([
            'name' => 'Pelanggan Lain',
            'email' => 'other@lowkey.test',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        $bronze = Package::where('slug', 'paket-bronze')->firstOrFail();
        $addon = Package::where('slug', 'standing-flower')->firstOrFail();
        $eventDate = now()->addDays(20)->toDateString();

        // Cek kuota
        $this->get(route('customer.cek-kuota', [
            'jenis_acara' => 'Pernikahan',
            'tanggal' => $eventDate,
            'kota' => 'Jakarta',
        ]))->assertOk()->assertSee('Cek Jadwal');

        // Form reservasi
        $this->actingAs($customer)
            ->get(route('customer.reservations.create', ['paket' => $bronze->slug, 'tanggal' => $eventDate]))
            ->assertOk()
            ->assertSee('Formulir Pemesanan Dekorasi');

        // Buat reservasi (Paket + Add-on)
        $storeResponse = $this->actingAs($customer)->post(route('customer.reservations.store'), [
            'package_id' => $bronze->id,
            'addon_ids' => [$addon->id],
            'event_date' => $eventDate,
            'event_time' => '11:00',
            'venue_name' => 'Ballroom Nusantara',
            'venue_address' => 'Jl. Sudirman No. 10, Jakarta',
            'concept_notes' => 'Tema putih dan emas hangat',
        ]);

        $reservation = Reservation::where('venue_name', 'Ballroom Nusantara')->firstOrFail();
        $storeResponse->assertRedirect(route('customer.reservations.show', $reservation));

        // Total dihitung di server: 800.000 + 350.000 = 1.150.000
        $this->assertEquals(1150000.00, (float) $reservation->total_amount);
        $this->assertEquals('menunggu', $reservation->status);
        $this->assertCount(2, $reservation->details);

        // Customer lain tidak bisa melihat detail reservasi ini (403)
        $this->actingAs($otherCustomer)
            ->get(route('customer.reservations.show', $reservation))
            ->assertForbidden();

        // Riwayat reservasi
        $this->actingAs($customer)
            ->get(route('customer.reservations.index'))
            ->assertOk()
            ->assertSee($reservation->reservation_code);

        // Empty state untuk user baru tanpa reservasi
        $this->actingAs($otherCustomer)
            ->get(route('customer.reservations.index'))
            ->assertOk()
            ->assertSee('Belum Ada Reservasi Dekorasi');

        // Upload bukti pembayaran gagal jika nominal melebihi total tagihan
        $this->actingAs($customer)->post(route('customer.reservations.payments.store', $reservation), [
            'payment_type' => 'dp',
            'amount' => 5000000,
            'bank_name' => 'BCA',
            'sender_name' => 'Rizky',
            'proof_image' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHasErrors('amount');

        // Upload bukti DP valid
        $this->actingAs($customer)->post(route('customer.reservations.payments.store', $reservation), [
            'payment_type' => 'dp',
            'amount' => 600000,
            'bank_name' => 'BCA',
            'sender_name' => 'Rizky',
            'proof_image' => UploadedFile::fake()->image('dp-bukti.jpg'),
        ])->assertRedirect(route('customer.reservations.show', $reservation));

        $payment = $reservation->payments()->firstOrFail();
        $this->assertEquals('menunggu_verifikasi', $payment->status);
        Storage::disk('public')->assertExists($payment->proof_image);

        // Tidak boleh upload lagi selama masih ada menunggu_verifikasi
        $this->actingAs($customer)->post(route('customer.reservations.payments.store', $reservation), [
            'payment_type' => 'pelunasan',
            'amount' => 550000,
            'bank_name' => 'BCA',
            'sender_name' => 'Rizky',
            'proof_image' => UploadedFile::fake()->image('pelunasan.jpg'),
        ])->assertSessionHas('error');

        // Validasi kuota tanggal penuh (maks 3 per hari)
        $fullDate = now()->addDays(30)->toDateString();
        for ($i = 0; $i < CustomerQuotaController::DAILY_QUOTA; $i++) {
            Reservation::create([
                'reservation_code' => 'RSV-FULL-' . $i,
                'user_id' => $otherCustomer->id,
                'event_date' => $fullDate,
                'venue_name' => 'Venue ' . $i,
                'venue_address' => 'Alamat ' . $i,
                'total_amount' => $bronze->price,
                'status' => 'diterima',
            ]);
        }

        $this->actingAs($customer)->post(route('customer.reservations.store'), [
            'package_id' => $bronze->id,
            'event_date' => $fullDate,
            'venue_name' => 'Venue Keempat',
            'venue_address' => 'Jl. Melati No. 4',
        ])->assertSessionHasErrors('event_date');

        // Pembatalan reservasi yang belum punya pembayaran
        $cancelRes = Reservation::create([
            'reservation_code' => 'RSV-CANCEL-1',
            'user_id' => $customer->id,
            'event_date' => now()->addDays(40)->toDateString(),
            'venue_name' => 'Venue Batal',
            'venue_address' => 'Alamat Batal',
            'total_amount' => $bronze->price,
            'status' => 'menunggu',
        ]);

        $this->actingAs($customer)
            ->patch(route('customer.reservations.cancel', $cancelRes))
            ->assertRedirect(route('customer.reservations.index'));

        $this->assertEquals('dibatalkan', $cancelRes->fresh()->status);
    }
}
