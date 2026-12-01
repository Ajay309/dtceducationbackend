<!DOCTYPE html>
<html>
<body style="font-family:Arial,sans-serif;font-size:15px;color:#1e293b;line-height:1.6">
    <p>Hi {{ $contactMessage->name }},</p>

    <p>Thanks for contacting {{ config('app.name') }}. We have received your message about
        <strong>"{{ $contactMessage->subject }}"</strong>.</p>

    <p>Our team will get back to you within <strong>1 to 2 working days</strong>.
        You do not need to send it again.</p>

    <p style="margin-top:24px">Regards,<br>Team {{ config('app.name') }}</p>

    <hr style="border:none;border-top:1px solid #e2e8f0;margin:24px 0">
    <p style="font-size:12px;color:#94a3b8">This is an automated message. If you did not contact us, you can ignore this email.</p>
</body>
</html>