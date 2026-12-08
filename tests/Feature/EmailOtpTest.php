<?php

namespace Tests\Feature;

use App\Mail\LoginOtpMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_prompts_for_otp_when_enabled_and_verifies_hashed_single_use_code(): void
    {
        Mail::fake();
        config([
            'otp.enabled' => true,
            'otp.expiry_minutes' => 5,
            'otp.length' => 6,
            'otp.max_attempts' => 5,
        ]);

        $user = User::factory()->create([
            'password' => Hash::make('SecretPass123!'),
        ]);

        $loginResponse = $this->post('/login', [
            'email' => $user->email,
            'password' => 'SecretPass123!',
        ]);

        $this->assertAuthenticatedAs($user);
        $loginResponse->assertRedirect(route('otp.verify'));

        // Cannot bypass OTP screen to reach dashboard
        $this->get(route('dashboard'))->assertRedirect(route('otp.verify'));

        $sentCode = null;
        Mail::assertSent(LoginOtpMail::class, function (LoginOtpMail $mail) use ($user, &$sentCode) {
            $sentCode = $mail->otpCode;

            return $mail->hasTo($user->email) && strlen($mail->otpCode) === 6;
        });

        $this->assertNotNull($sentCode);

        $otpRecord = EmailOtp::where('user_id', $user->id)->firstOrFail();
        $this->assertNotSame($sentCode, $otpRecord->code_hash);
        $this->assertTrue(Hash::check($sentCode, $otpRecord->code_hash));

        // Wrong OTP increments attempts and fails
        $this->post(route('otp.verify.submit'), ['otp' => '000000' === $sentCode ? '111111' : '000000'])
            ->assertSessionHasErrors('otp');
        $this->assertSame(1, $otpRecord->fresh()->attempts);

        // Valid OTP grants access
        $this->post(route('otp.verify.submit'), ['otp' => $sentCode])
            ->assertRedirect(route('dashboard'));
        $this->assertNotNull($otpRecord->fresh()->used_at);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_expired_and_max_attempted_otps_are_rejected(): void
    {
        Mail::fake();
        config([
            'otp.enabled' => true,
            'otp.max_attempts' => 2,
        ]);

        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['otp_verified' => false]);

        EmailOtp::create([
            'user_id' => $user->id,
            'code_hash' => Hash::make('123456'),
            'attempts' => 0,
            'expires_at' => now()->subMinute(),
            'last_sent_at' => now()->subMinutes(6),
        ]);

        $this->post(route('otp.verify.submit'), ['otp' => '123456'])
            ->assertSessionHasErrors('otp');

        // Fresh OTP locked out after max attempts
        $freshOtp = EmailOtp::create([
            'user_id' => $user->id,
            'code_hash' => Hash::make('654321'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'last_sent_at' => now(),
        ]);

        $this->post(route('otp.verify.submit'), ['otp' => '111111'])->assertSessionHasErrors('otp');
        $this->post(route('otp.verify.submit'), ['otp' => '222222'])->assertSessionHasErrors('otp');
        $this->assertNotNull($freshOtp->fresh()->used_at);

        // Even correct code is rejected once invalidated
        $this->post(route('otp.verify.submit'), ['otp' => '654321'])->assertSessionHasErrors('otp');
    }

    public function test_otp_resend_respects_cooldown_and_issues_new_code(): void
    {
        Mail::fake();
        config([
            'otp.enabled' => true,
            'otp.resend_cooldown_seconds' => 60,
        ]);

        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['otp_verified' => false]);

        $oldOtp = EmailOtp::create([
            'user_id' => $user->id,
            'code_hash' => Hash::make('123456'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'last_sent_at' => now(),
        ]);

        // Cooldown blocks immediate resend
        $this->post(route('otp.resend'))->assertSessionHasErrors('otp');

        // After cooldown expires, resend succeeds and invalidates old OTP
        $oldOtp->update(['last_sent_at' => now()->subSeconds(65)]);
        $this->post(route('otp.resend'))->assertSessionHas('status');

        $this->assertNotNull($oldOtp->fresh()->used_at);
        Mail::assertSent(LoginOtpMail::class);
    }
}
