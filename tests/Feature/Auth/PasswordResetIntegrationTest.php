<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasswordResetIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function createResetToken(User $user): string
    {
        $token = Str::random(60);
        $hashedToken = bcrypt($token);
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => $hashedToken,
            'created_at' => now(),
        ]);
        return $token;
    }

    public function test_full_customer_password_reset_flow()
    {
        $user = User::factory()->create(['role' => 'customer', 'email' => 'customer@test.com', 'password' => bcrypt('oldpass')]);

        // Create reset token manually (simulating the forgot password flow)
        $token = $this->createResetToken($user);

        // 1. Visit reset form
        $this->get('/reset-password/' . $token . '?email=' . urlencode($user->email))
             ->assertOk()
             ->assertViewIs('auth.reset-password');

        // 2. Submit new password
        $this->post('/reset-password/' . $token, [
            'email' => $user->email,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect('/login')
          ->assertSessionHas('status', 'Kata sandi berhasil direset. Silakan login.');

        // 3. Verify login works with new password
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'newpassword123',
        ])->assertRedirect('/');
    }

    public function test_full_admin_password_reset_flow()
    {
        $user = User::factory()->create(['role' => 'admin', 'email' => 'admin@test.com', 'password' => bcrypt('oldpass')]);
        $token = $this->createResetToken($user);

        $this->post('/admin/forgot-password', ['email' => 'admin@test.com'])
             ->assertRedirect('/admin/forgot-password');

        $this->post('/admin/reset-password/' . $token, [
            'email' => $user->email,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect('/admin/login');

        $this->post('/admin/login', [
            'email' => $user->email,
            'password' => 'newpassword123',
        ])->assertRedirect('/admin/dashboard');
    }
}