<?php

return [
    // Bunny jodne ke baad .env me REQUIRE_READY_VIDEOS=true kar dena
    'require_ready_videos' => env('REQUIRE_READY_VIDEOS', false),
    'min_review_progress' => (int) env('MIN_REVIEW_PROGRESS', 20),
    'contact_email' => env('CONTACT_EMAIL'),
    'require_verified_email' => env('REQUIRE_VERIFIED_EMAIL', true),
'frontend_url' => env('FRONTEND_URL', 'http://localhost:3000'),
    'contact_auto_reply' => env('CONTACT_AUTO_REPLY', true),
'login_otp' => env('LOGIN_OTP', false),
];