<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_login_with_valid_credentials(): void
    {
        $customer = User::create([
            'name' => 'Pelanggan Test',
            'email' => 'pelanggan@lowkey.test',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        $response = $this->post(route('customer.login.store'), [
            'email' => 'pelanggan@lowkey.test',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($customer);
    }

    public function test_customer_login_fails_with_wrong_password_or_non_customer_roles(): void
    {
        User::create([
            'name' => 'Pelanggan Test',
            'email' => 'pelanggan@lowkey.test',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        User::create([
            'name' => 'Admin Test',
            'email' => 'admin@lowkey.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        User::create([
            'name' => 'Keuangan Test',
            'email' => 'keuangan@lowkey.test',
            'password' => Hash::make('password123'),
            'role' => 'keuangan',
        ]);

        // Password salah
        $this->post(route('customer.login.store'), [
            'email' => 'pelanggan@lowkey.test',
            'password' => 'salahpassword',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();

        // Akun admin ditolak di login customer
        $this->post(route('customer.login.store'), [
            'email' => 'admin@lowkey.test',
            'password' => 'password123',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();

        // Akun keuangan ditolak di login customer
        $this->post(route('customer.login.store'), [
            'email' => 'keuangan@lowkey.test',
            'password' => 'password123',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();

        // Email tidak terdaftar
        $this->post(route('customer.login.store'), [
            'email' => 'tidakada@lowkey.test',
            'password' => 'password123',
        ])->assertSessionHasErrors('login');

        // Format email tidak valid & field kosong
        $this->post(route('customer.login.store'), [
            'email' => 'bukan-email',
            'password' => '',
        ])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_admin_and_keuangan_portal_login_and_customer_rejection(): void
    {
        $customer = User::create([
            'name' => 'Pelanggan Test',
            'email' => 'pelanggan@lowkey.test',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@lowkey.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $keuangan = User::create([
            'name' => 'Keuangan Test',
            'email' => 'keuangan@lowkey.test',
            'password' => Hash::make('password123'),
            'role' => 'keuangan',
        ]);

        // Customer ditolak di portal admin/keuangan
        $this->post(route('admin.login.store'), [
            'email' => $customer->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();

        // Admin masuk ke admin dashboard
        $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'password123',
        ])->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin);

        $this->post(route('logout'));

        // Keuangan masuk ke keuangan dashboard
        $this->post(route('admin.login.store'), [
            'email' => $keuangan->email,
            'password' => 'password123',
        ])->assertRedirect('/keuangan/dashboard');
        $this->assertAuthenticatedAs($keuangan);
    }

    public function test_customer_registration_locks_role_and_prevents_duplicate_email(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Calon Pengantin',
            'email' => 'pengantin@lowkey.test',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'admin', // mencoba eskalasi role dari form
        ]);

        $response->assertRedirect('/');
        $this->assertDatabaseHas('users', [
            'email' => 'pengantin@lowkey.test',
            'role' => 'customer',
        ]);

        $user = User::where('email', 'pengantin@lowkey.test')->firstOrFail();
        $this->assertTrue(Hash::check('Password123', $user->password));

        $this->post(route('logout'));

        // Email duplikat ditolak
        $this->post(route('register.store'), [
            'name' => 'Duplikat',
            'email' => 'pengantin@lowkey.test',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertSessionHasErrors('email');
    }

    public function test_logout_and_cross_role_access_protection(): void
    {
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'c@lowkey.test',
            'password' => Hash::make('password123'),
            'role' => 'customer',
        ]);

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'a@lowkey.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $keuangan = User::create([
            'name' => 'Keuangan',
            'email' => 'k@lowkey.test',
            'password' => Hash::make('password123'),
            'role' => 'keuangan',
        ]);

        // Cross role checks -> 403
        $this->actingAs($customer)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/keuangan/dashboard')->assertForbidden();

        $this->actingAs($admin)->get('/keuangan/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/reservasi')->assertForbidden();

        $this->actingAs($keuangan)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($keuangan)->get('/reservasi')->assertForbidden();

        // Logout & cek akses route terproteksi setelah logout
        $this->actingAs($customer)->post(route('logout'))->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/reservasi')->assertRedirect(route('login'));
        $this->get('/cek-status-pembayaran')->assertRedirect(route('login'));
    }
}
