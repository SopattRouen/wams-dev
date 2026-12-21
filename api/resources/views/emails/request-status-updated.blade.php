<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $appName }} request updated</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f5f7; font-family: Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f5f7; padding:32px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="480" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:8px; overflow:hidden;">
                    <tr>
                        <td style="padding:32px 32px 8px 32px; text-align:center;">
                            <img src="{{ $message->embed(public_path('images/rms-logo.png')) }}" width="56" height="56" alt="{{ $appName }}" style="display:block; margin:0 auto 12px auto;">
                            <h2 style="margin:0; color:#1f2937;">{{ $appName }}</h2>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:8px 32px 0 32px; text-align:center;">
                            <p style="color:#374151; font-size:15px; margin:16px 0 0 0;">
                                Your request <strong>{{ $requestName }}</strong>@if($requestCode) ({{ $requestCode }})@endif has been updated: <strong>{{ $actionLabel }}</strong>.
                            </p>
                        </td>
                    </tr>
                    @if($statusName)
                        <tr>
                            <td style="padding:24px 32px; text-align:left;">
                                <div style="padding:16px; background-color:#f3f4f6; border-radius:8px; font-size:14px; color:#111827; text-align:center;">
                                    Current status: <strong>{{ $statusName }}</strong>
                                </div>
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <td style="padding:0 32px 32px 32px; text-align:center;">
                            <p style="color:#6b7280; font-size:13px; margin:0;">
                                If you have questions about this update, please contact us.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
