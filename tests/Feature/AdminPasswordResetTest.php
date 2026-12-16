<?php

namespace Tests\Feature;

use App\Mail\PasswordResetOtpMail;
use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_reset_password_with_otp(): void
    {
        Mail::fake();

        Admin::factory()->create([
            'name' => 'Main Admin',
            'email' => 'admin@example.com',
            'password' => 'old-password',
        ]);

        $forgot = $this->post('/admin/forgot-password', [
            'email' => 'admin@example.com',
        ]);

        $forgot->assertRedirect(route('admin.password.reset'));
        $otp = (string) session('otp');

        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use ($otp): bool {
            return $mail->hasTo('admin@example.com')
                && $mail->otp === $otp
                && $mail->recipientName === 'Main Admin'
                && $mail->accountType === 'Admin Panel';
        });

        // Invalid OTP fails
        $this->post('/admin/reset-password', [
            'email' => 'admin@example.com',
            'otp' => '000000',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasErrors('otp');

        // Valid emailed OTP succeeds
        $this->post('/admin/reset-password', [
            'email' => 'admin@example.com',
            'otp' => $otp,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('admin.login'));

        // Old password fails
        $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'old-password',
        ])->assertSessionHasErrors('email');

        // New password succeeds
        $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'new-password',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_reset_otp_expires(): void
    {
        Mail::fake();

        Admin::factory()->create([
            'email' => 'expired-admin@example.com',
        ]);

        $this->post('/admin/forgot-password', [
            'email' => 'expired-admin@example.com',
        ])->assertRedirect(route('admin.password.reset'));

        $otp = (string) session('otp');

        $this->travel(11)->minutes();

        $this->post('/admin/reset-password', [
            'email' => 'expired-admin@example.com',
            'otp' => $otp,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasErrors('otp');
    }

    public function test_admin_reset_otp_attempts_are_limited(): void
    {
        Admin::factory()->create([
            'email' => 'admin@example.com',
        ]);

        $this->post('/admin/forgot-password', [
            'email' => 'admin@example.com',
        ])->assertRedirect(route('admin.password.reset'));

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/reset-password', [
                'email' => 'admin@example.com',
                'otp' => '111111',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])->assertSessionHasErrors('otp');
        }

        $this->post('/admin/reset-password', [
            'email' => 'admin@example.com',
            'otp' => '111111',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasErrors('otp');

        $this->assertSame(5, DB::table('admin_password_reset_otps')->where('email', 'admin@example.com')->value('attempts'));
    }
}
