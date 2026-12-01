<!DOCTYPE html>
<html>
<body style="margin:0;background:#f1f5f9;font-family:Arial,sans-serif;">
  <div style="max-width:480px;margin:24px auto;background:#ffffff;border-radius:12px;padding:32px;">
    <h2 style="margin:0 0 8px;color:#0f172a;">Your login code</h2>
    <p style="color:#475569;">Hi {{ $name }}, use this code to finish signing in to DTC Education.</p>
    <p style="font-size:34px;font-weight:700;letter-spacing:8px;text-align:center;margin:24px 0;color:#2563eb;">{{ $code }}</p>
    <p style="color:#475569;font-size:14px;">This code expires in {{ $minutes }} minutes. If you did not try to sign in, please change your password.</p>
  </div>
</body>
</html>