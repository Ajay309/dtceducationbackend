<!DOCTYPE html>
<html>
<body style="font-family:Arial,sans-serif;font-size:15px;color:#1e293b;line-height:1.6">
    <p>Hi {{ $contactMessage->name }},</p>

    <div>{!! nl2br(e($replyBody)) !!}</div>

    <p style="margin-top:24px">Regards,<br>Team {{ config('app.name') }}</p>

    <hr style="border:none;border-top:1px solid #e2e8f0;margin:24px 0">
    <p style="font-size:13px;color:#64748b">
        <strong>Your message ({{ $contactMessage->created_at->format('d M Y') }}):</strong><br>
        {!! nl2br(e($contactMessage->message)) !!}
    </p>
</body>
</html>