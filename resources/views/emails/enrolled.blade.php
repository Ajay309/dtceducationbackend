@extends('emails.layout')
@section('content')
<p style="margin:0 0 12px;">Hi {{ $user->name }},</p>
<p style="margin:0 0 20px;">You are now enrolled in <strong>{{ $course->title }}</strong>. You have lifetime access, so
    you can start right away and learn at your own pace.</p>
<p style="margin:0 0 24px;">
    <a href="{{ rtrim(config('lms.frontend_url'), '/') }}/learn/{{ $course->id }}"
        style="background:#4f46e5;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:bold;display:inline-block;">Start
        learning</a>
</p>
<p style="margin:0;font-size:13px;color:#64748b;">Complete all the lessons to download your certificate from the My
    Learning page.</p>
@endsection