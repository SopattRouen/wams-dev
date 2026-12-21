<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $appName }} verification code</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f5f7; font-family: Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f5f7; padding:32px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="480" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:8px; overflow:hidden;">
                    <tr>
                        <td style="padding:32px 32px 8px 32px; text-align:center;">
                            <h2 style="margin:0; color:#1f2937;">{{ $appName }}</h2>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:8px 32px 0 32px; text-align:center;">
                            <p style="color:#374151; font-size:15px; margin:16px 0 0 0;">
                                @if ($purpose === 'reset_password')
                                    Use the code below to reset your password.
                                @else
                                    Use the code below to verify your email address.
                                @endif
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px 32px; text-align:center;">
                            <div style="display:inline-block; padding:16px 32px; background-color:#f3f4f6; border-radius:8px; font-size:32px; font-weight:bold; letter-spacing:8px; color:#111827;">
                                {{ $code }}
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 32px 32px 32px; text-align:center;">
                            <p style="color:#6b7280; font-size:13px; margin:0;">
                                This code expires in 10 minutes. If you didn't request this, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
