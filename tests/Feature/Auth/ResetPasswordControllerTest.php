<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ResetPasswordControllerTest extends TestCase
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

    public function test_customer_can_reset_password()
    {
        $user = User::factory()->create(['role' => 'customer', 'password' => bcrypt('oldpass')]);
        $token = $this->createResetToken($user);

        $response = $this->post('/reset-password/' . $token, [
            'email' => $user->email,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertRedirect('/login')
                 ->assertSessionHas('status', 'Kata sandi berhasil direset. Silakan login.');

        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }

    public function test_admin_can_reset_password()
    {
        $user = User::factory()->create(['role' => 'admin', 'password' => bcrypt('oldpass')]);
        $token = $this->createResetToken($user);

        $response = $this->post('/admin/reset-password/' . $token, [
            'email' => $user->email,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertRedirect('/admin/login')
                 ->assertSessionHas('status', 'Kata sandi berhasil direset. Silakan login.');

        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }

    public function test_reset_rejects_mismatched_passwords()
    {
        $user = User::factory()->create();
        $token = $this->createResetToken($user);

        $response = $this->post('/reset-password/' . $token, [
            'email' => $user->email,
            'password' => 'newpassword123',
            'password_confirmation' => 'different',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_reset_rejects_expired_token()
    {
        $user = User::factory()->create();
        $token = $this->createResetToken($user);
        // Manually expire token in DB
        DB::table('password_reset_tokens')->where('email', $user->email)->update(['created_at' => now()->subHours(2)]);

        $response = $this->post('/reset-password/' . $token, [
            'email' => $user->email,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertSessionHasErrors('email');
    }
}