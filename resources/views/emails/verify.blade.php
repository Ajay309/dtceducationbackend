@extends('emails.layout')
@section('content')
<p style="margin:0 0 12px;">Hi {{ $user->name }},</p>
<p style="margin:0 0 20px;">Welcome to {{ config('app.name') }}! Please confirm your email address to start buying and
    learning from our courses.</p>
<p style="margin:0 0 24px;">
    <a href="{{ $url }}"
        style="background:#4f46e5;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:bold;display:inline-block;">Verify
        my email</a>
</p>
<p style="margin:0 0 8px;font-size:13px;color:#64748b;">This link is valid for 24 hours. If the button does not work,
    copy this link into your browser:</p>
<p style="margin:0 0 16px;font-size:12px;word-break:break-all;color:#4f46e5;">{{ $url }}</p>
<p style="margin:0;font-size:13px;color:#64748b;">If you did not create an account, you can safely ignore this email.
</p>
@endsection