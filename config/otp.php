<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Optional Email OTP Verification
    |--------------------------------------------------------------------------
    |
    | When enabled, authenticated users are prompted for a single-use email
    | OTP after signing in before accessing private management routes.
    |
    */
    'enabled' => filter_var(env('EMAIL_OTP_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    'expiry_minutes' => (int) env('EMAIL_OTP_EXPIRY_MINUTES', 5),

    'length' => (int) env('EMAIL_OTP_LENGTH', 6),

    'max_attempts' => (int) env('EMAIL_OTP_MAX_ATTEMPTS', 5),

    'resend_cooldown_seconds' => (int) env('EMAIL_OTP_RESEND_COOLDOWN_SECONDS', 60),
];
