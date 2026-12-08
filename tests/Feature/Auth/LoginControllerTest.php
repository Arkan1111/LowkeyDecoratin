<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_login()
    {
        $user = User::factory()->create([
            'role' => 'customer',
            'email' => 'customer@test.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'customer@test.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/')
                 ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_login()
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/admin/dashboard')
                 ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_keuangan_can_login()
    {
        $user = User::factory()->create([
            'role' => 'keuangan',
            'email' => 'keuangan@test.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'keuangan@test.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/keuangan/dashboard')
                 ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password()
    {
        User::factory()->create([
            'role' => 'customer',
            'email' => 'customer@test.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'customer@test.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_fails_with_nonexistent_email()
    {
        $response = $this->post('/login', [
            'email' => 'nonexistent@test.com',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_throttles_requests()
    {
        User::factory()->create([
            'email' => 'throttle@test.com',
            'password' => bcrypt('password123'),
        ]);

        // 5 requests allowed
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'throttle@test.com',
                'password' => 'wrongpassword',
            ]);
        }

        // 6th request should be throttled
        $response = $this->post('/login', [
            'email' => 'throttle@test.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(429);
    }
}