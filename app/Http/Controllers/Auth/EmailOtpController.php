<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\EmailOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailOtpController extends Controller
{
    public function __construct(
        private readonly EmailOtpService $otpService,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        if (! $this->otpService->isEnabled() || $request->session()->get('otp_verified', false)) {
            return redirect()->route('dashboard');
        }

        return view('auth.verify-otp', [
            'email' => $request->user()->email,
            'otpLength' => (int) config('otp.length', 6),
            'cooldownSeconds' => $this->otpService->secondsUntilResend($request->user()),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        if (! $this->otpService->isEnabled()) {
            $request->session()->put('otp_verified', true);

            return redirect()->intended(route('dashboard'));
        }

        $length = max(4, min(8, (int) config('otp.length', 6)));

        $validated = $request->validate([
            'otp' => ['required', 'string', 'digits:'.$length],
        ]);

        $result = $this->otpService->verify($request->user(), $validated['otp']);

        if (! $result['ok']) {
            $message = match ($result['reason'] ?? 'invalid') {
                'expired' => 'This verification code has expired or is no longer active. Please request a new code.',
                'max_attempts' => 'Maximum verification attempts exceeded. Please request a new code.',
                default => 'Invalid verification code. '.(($result['remaining'] ?? 0) > 0
                    ? $result['remaining'].' attempt(s) remaining.'
                    : 'Please request a new code.'),
            };

            return back()->withErrors(['otp' => $message]);
        }

        $request->session()->put('otp_verified', true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function resend(Request $request): RedirectResponse
    {
        if (! $this->otpService->isEnabled()) {
            return redirect()->route('dashboard');
        }

        $waitSeconds = $this->otpService->secondsUntilResend($request->user());
        if ($waitSeconds > 0) {
            return back()->withErrors([
                'otp' => "Please wait {$waitSeconds} seconds before requesting another code.",
            ]);
        }

        $this->otpService->sendForUser($request->user());

        return back()->with('status', 'A new verification code has been sent to your email address.');
    }
}
