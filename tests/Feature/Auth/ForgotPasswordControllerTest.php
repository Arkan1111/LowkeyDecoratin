<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ForgotPasswordControllerTest extends TestCase
{
    use RefreshDatabase;
    public function test_customer_forgot_password_sends_email()
    {
        Notification::fake();

        $user = User::factory()->create(['role' => 'customer', 'email' => 'customer@test.com']);

        $response = $this->post('/forgot-password', ['email' => 'customer@test.com']);

        $response->assertRedirect('/forgot-password')
                 ->assertSessionHas('status', 'Link reset kata sandi telah dikirim ke email Anda.');

        // Verify notification queued
        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_admin_forgot_password_sends_email()
    {
        Notification::fake();

        $user = User::factory()->create(['role' => 'admin', 'email' => 'admin@test.com']);

        $response = $this->post('/admin/forgot-password', ['email' => 'admin@test.com']);

        $response->assertRedirect('/admin/forgot-password')
                 ->assertSessionHas('status', 'Link reset kata sandi telah dikirim ke email Anda.');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

}