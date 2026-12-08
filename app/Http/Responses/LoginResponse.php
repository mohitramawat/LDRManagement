<?php

namespace App\Http\Responses;

use App\Services\EmailOtpService;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    public function __construct(
        private readonly EmailOtpService $otpService,
    ) {}

    public function toResponse($request): Response
    {
        $user = $request->user();

        if ($this->otpService->isEnabled() && $user) {
            $request->session()->put('otp_verified', false);
            $this->otpService->sendForUser($user);

            return $request->wantsJson()
                ? new JsonResponse(['two_factor' => false, 'otp_required' => true], 200)
                : redirect()->route('otp.verify');
        }

        $request->session()->put('otp_verified', true);

        return $request->wantsJson()
            ? new JsonResponse(['two_factor' => false, 'otp_required' => false], 200)
            : redirect()->intended(config('fortify.home', '/dashboard'));
    }
}
