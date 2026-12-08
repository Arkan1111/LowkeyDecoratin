<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Tests\TestCase;

class ResetPasswordNotificationTest extends TestCase
{
    public function test_notification_contains_reset_link_and_branding()
    {
        $user = User::factory()->create(['name' => 'Test User']);
        $notification = new ResetPasswordNotification('fake-token-123');
        $mail = $notification->toMail($user);

        $this->assertStringContainsString('Reset Kata Sandi', $mail->subject);
        $this->assertStringContainsString('Lowkey Decoration', $mail->render());
        $this->assertStringContainsString('fake-token-123', $mail->render());
        $this->assertStringContainsString(urlencode($user->email), $mail->render());
        $this->assertStringContainsString('Test User', $mail->render());
    }
}