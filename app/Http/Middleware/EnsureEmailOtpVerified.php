<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailOtpVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if (
            config('otp.enabled', false)
            && $request->user()
            && ! $request->session()->get('otp_verified', false)
        ) {
            return redirect()->route('otp.verify');
        }

        return $next($request);
    }
}
