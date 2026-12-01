<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:24px 12px;">
  <tr><td align="center">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:12px;overflow:hidden;">
      <tr><td style="background:#4f46e5;padding:20px 28px;color:#ffffff;font-size:20px;font-weight:bold;">{{ config('app.name') }}</td></tr>
      <tr><td style="padding:28px;font-size:15px;line-height:1.6;">@yield('content')</td></tr>
    </table>
    <p style="max-width:560px;font-size:12px;color:#94a3b8;margin:16px 0 0;">
      &copy; {{ date('Y') }} {{ config('app.name') }}. Questions? Just reply to this email.
    </p>
  </td>
</tr>
</table>
</body>
</html>