<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login Verification Code</title>
</head>
<body style="margin:0; padding:0; background-color:#F4F6F9; font-family: Arial, Helvetica, sans-serif; color:#1E293B;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding: 32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:540px; background:#FFFFFF; border-radius:12px; overflow:hidden; border:1px solid #E2E8F0;">
                    <tr>
                        <td style="background:#0F2744; padding:24px 28px; border-bottom:3px solid #D4A574;">
                            <h1 style="margin:0; font-size:20px; color:#FFFFFF; letter-spacing:0.3px;">
                                Shri L.D. Ramawat Travels
                            </h1>
                            <p style="margin:4px 0 0; font-size:12px; color:#D4A574; text-transform:uppercase; letter-spacing:1px;">
                                Management System Security
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 16px; font-size:15px;">Hello {{ $user->name }},</p>
                            <p style="margin:0 0 20px; font-size:14px; line-height:1.6; color:#475569;">
                                Use the following one-time verification code to complete your sign-in to the LDR Travels Management System:
                            </p>

                            <div style="background:#F4F6F9; border:1px solid #CBD5E1; border-radius:10px; padding:18px; text-align:center; margin:0 0 20px;">
                                <span style="font-size:32px; font-weight:700; letter-spacing:8px; color:#0F2744;">{{ $otpCode }}</span>
                            </div>

                            <p style="margin:0 0 12px; font-size:13px; color:#475569;">
                                This code will expire in <strong>{{ $expiryMinutes }} minutes</strong> and can only be used once.
                            </p>
                            <p style="margin:0; font-size:13px; color:#64748B;">
                                If you did not attempt to sign in, please contact your system administrator immediately.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#F8FAFC; padding:16px 28px; border-top:1px solid #E2E8F0; font-size:12px; color:#64748B;">
                            &copy; {{ date('Y') }} Shri L.D. Ramawat Travels. Internal Staff Portal.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
