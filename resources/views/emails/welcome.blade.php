@extends('emails.layout')
@section('content')
<p style="margin:0 0 12px;">Hi {{ $user->name }},</p>
<p style="margin:0 0 16px;">Your email is verified and your account is ready. Here is how to get going:</p>
<ul style="margin:0 0 24px;padding-left:20px;">
  <li>Browse courses and read reviews from other learners</li>
  <li>Learn at your own pace and track your progress</li>
  <li>Finish a course to earn a certificate anyone can verify</li>
</ul>
<p style="margin:0;">
  <a href="{{ rtrim(config('lms.frontend_url'), '/') }}/courses" style="background:#4f46e5;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:bold;display:inline-block;">Explore courses</a>
</p>
@endsection