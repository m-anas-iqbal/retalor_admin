<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset OTP</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f5f7;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#18181b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background-color:#ffffff;border:1px solid #e4e4e7;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="padding:24px 28px;border-bottom:1px solid #e4e4e7;background-color:#09090b;color:#ffffff;">
                            <div style="font-size:18px;font-weight:700;letter-spacing:0.2px;">{{ config('app.name', 'Retalors') }}</div>
                            <div style="font-size:12px;color:#a1a1aa;margin-top:4px;">{{ $accountType }} &middot; Security Verification</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 12px;font-size:15px;line-height:1.5;">
                                Hello <strong>{{ $recipientName }}</strong>,
                            </p>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#52525b;">
                                We received a request to reset the password for your <strong>{{ $accountType }}</strong>. Use the 6-digit verification code below to complete your password reset:
                            </p>

                            <div style="margin:24px 0;padding:18px 20px;background-color:#f4f4f5;border:1px solid #d4d4d8;border-radius:10px;text-align:center;">
                                <div style="font-size:11px;text-transform:uppercase;letter-spacing:1.2px;color:#71717a;margin-bottom:6px;">
                                    One-Time Verification Code
                                </div>
                                <div style="font-size:32px;font-weight:800;letter-spacing:8px;color:#09090b;font-family:'Courier New',Courier,monospace;">
                                    {{ $otp }}
                                </div>
                            </div>

                            <p style="margin:0 0 16px;font-size:13px;line-height:1.6;color:#52525b;">
                                This code will expire in <strong>{{ $expiresInMinutes }} minutes</strong>. Do not share this code with anyone.
                            </p>

                            <div style="margin-top:20px;padding:12px 14px;background-color:#fafafa;border-left:3px solid #71717a;border-radius:4px;font-size:12px;line-height:1.5;color:#52525b;">
                                <strong>Didn't request this?</strong> If you did not request a password reset, you can safely ignore this email. Your password will remain unchanged.
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px;border-top:1px solid #e4e4e7;background-color:#fafafa;font-size:12px;color:#71717a;text-align:center;">
                            &copy; {{ date('Y') }} {{ config('app.name', 'Retalors') }}. Automated security message.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
