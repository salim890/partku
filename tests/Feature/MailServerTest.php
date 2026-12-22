<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class MailServerTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_otp_mail_and_user_can_verify()
    {
        Mail::fake();

        $response = $this->post(route('register'), [
            'name' => 'Dimas Sadali',
            'email' => 'sadalidim@gmail.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => 'on',
        ]);

        $response->assertRedirect(route('verify.otp.form'));
        $this->assertEquals('sadalidim@gmail.com', session('verify_email'));

        $sentOtp = null;
        Mail::assertSent(OtpMail::class, function ($mail) use (&$sentOtp) {
            if ($mail->hasTo('sadalidim@gmail.com')) {
                $sentOtp = $mail->otp;
                return true;
            }
            return false;
        });

        $user = User::where('email', 'sadalidim@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->otp_code);
        $this->assertNotNull($sentOtp);
        $this->assertNotEquals((string) $sentOtp, $user->otp_code);
        $this->assertTrue(Hash::check((string) $sentOtp, $user->otp_code));

        // Submit correct plaintext OTP
        $verifyResponse = $this->withSession(['verify_email' => 'sadalidim@gmail.com'])
            ->post(route('verify.otp.submit'), [
                'otp_code' => (string) $sentOtp,
            ]);

        $verifyResponse->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->otp_code);
    }

    public function test_forgot_password_sends_reset_link_and_user_can_reset_password()
    {
        $user = User::factory()->create([
            'email' => 'sadalidim@gmail.com',
            'password' => Hash::make('oldpassword'),
            'role' => 'customer',
        ]);

        // 1. Request Reset Link
        $response = $this->post(route('password.email'), [
            'email' => 'sadalidim@gmail.com',
        ]);

        $response->assertSessionHas('success');

        // 2. Generate token to simulate clicking the email link
        $token = Password::broker()->createToken($user);

        $resetPageResponse = $this->get(route('password.reset', [
            'token' => $token,
            'email' => 'sadalidim@gmail.com',
        ]));

        $resetPageResponse->assertStatus(200);

        // 3. Submit New Password
        $submitResponse = $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'sadalidim@gmail.com',
            'password' => 'newsecretpass123',
            'password_confirmation' => 'newsecretpass123',
        ]);

        $submitResponse->assertRedirect(route('login'));
        $submitResponse->assertSessionHas('success');

        // 4. Verify user can login with new password
        $user->refresh();
        $this->assertTrue(Hash::check('newsecretpass123', $user->password));

        $loginResponse = $this->post(route('login'), [
            'email' => 'sadalidim@gmail.com',
            'password' => 'newsecretpass123',
        ]);

        $loginResponse->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }
}
