<?php

use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\ContactMessageController as AdminContactMessageController;
use App\Http\Controllers\Api\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Api\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Api\Admin\InstructorController as AdminInstructorController;
use App\Http\Controllers\Api\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Api\Admin\SalesReportController;
use App\Http\Controllers\Api\Admin\StatsController as AdminStatsController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\CertificateController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\EmailVerificationController;
use App\Http\Controllers\Api\Instructor\AttachmentController as InstructorAttachmentController;
use App\Http\Controllers\Api\Instructor\CourseController as InstructorCourseController;
use App\Http\Controllers\Api\Instructor\CourseStudentController as InstructorCourseStudentController;
use App\Http\Controllers\Api\Instructor\CourseSubmissionController;
use App\Http\Controllers\Api\Instructor\LessonController as InstructorLessonController;
use App\Http\Controllers\Api\Instructor\LessonVideoController;
use App\Http\Controllers\Api\Instructor\SectionController as InstructorSectionController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\Public\CategoryController as PublicCategoryController;
use App\Http\Controllers\Api\Public\CourseController as PublicCourseController;
use App\Http\Controllers\Api\Public\InstructorController as PublicInstructorController;
use App\Http\Controllers\Api\Public\PreviewController as PublicPreviewController;
use App\Http\Controllers\Api\Public\ReviewController as PublicReviewController;
use App\Http\Controllers\Api\Student\CartController;
use App\Http\Controllers\Api\Student\CheckoutController;
use App\Http\Controllers\Api\Student\FreeEnrollmentController;
use App\Http\Controllers\Api\Student\MyLearningController;
use App\Http\Controllers\Api\Student\OrderController as StudentOrderController;
use App\Http\Controllers\Api\Student\PaymentVerifyController;
use App\Http\Controllers\Api\Student\ProgressController;
use App\Http\Controllers\Api\Student\ResourceDownloadController;
use App\Http\Controllers\Api\Student\ReviewController as StudentReviewController;
use App\Http\Controllers\Api\Webhook\RazorpayWebhookController;
use App\Http\Controllers\Api\WishlistController;
use App\Http\Middleware\RequireVerifiedEmail;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Public\SeoController as PublicSeoController;
use App\Http\Controllers\Api\Admin\SeoPageController as AdminSeoPageController;
use App\Http\Controllers\Api\Auth\PasswordResetController;
use App\Http\Controllers\Api\Auth\GoogleAuthController;
use App\Http\Controllers\Api\LessonStreamController;
    use App\Http\Controllers\Api\Auth\LoginOtpController;





/*
|--------------------------------------------------------------------------
| Auth (login/register par rate limit)
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
});

// SEO data (Next.js server se aata hai, isliye throttle zyada rakha h)
Route::prefix('seo')->middleware('throttle:300,1')->group(function () {
    Route::get('pages/{key}', [PublicSeoController::class, 'page'])->where('key', '[a-z0-9-]+');
    Route::get('courses/{slug}', [PublicSeoController::class, 'course']);
    Route::get('categories/{slug}', [PublicSeoController::class, 'category']);
    Route::get('instructors/{id}', [PublicSeoController::class, 'instructor'])->whereNumber('id');
    Route::get('sitemap', [PublicSeoController::class, 'sitemap']);
});

/*
|--------------------------------------------------------------------------
| Public (bina login)
|--------------------------------------------------------------------------
*/
Route::get('resources/{resource}/download', [ResourceDownloadController::class, 'download'])
    ->whereNumber('resource')
    ->middleware(['signed', 'throttle:30,1'])
    ->name('resources.download');
Route::get('certificates/verify/{code}', [CertificateController::class, 'verify'])->middleware('throttle:30,1');
Route::post('contact', [ContactController::class, 'store'])->middleware('throttle:5,10');   // 10 min mein 5 message
Route::post('email/verify', [EmailVerificationController::class, 'verify'])->middleware('throttle:10,1');

// Razorpay server se aata hai, bearer token nahi hota. Signature controller mein check hota hai.
Route::post('webhooks/razorpay', RazorpayWebhookController::class);

Route::middleware('throttle:60,1')->group(function () {
    Route::get('categories', [PublicCategoryController::class, 'index']);
    Route::get('courses', [PublicCourseController::class, 'index']);
    Route::get('courses/{slug}', [PublicCourseController::class, 'show']);
    Route::get('courses/{slug}/reviews', [PublicReviewController::class, 'index']);
    Route::get('instructors/{id}', [PublicInstructorController::class, 'show'])->whereNumber('id');
    Route::post('forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:5,15');
Route::post('reset-password',  [PasswordResetController::class, 'reset'])->middleware('throttle:10,15');
Route::post('auth/google', [GoogleAuthController::class, 'login'])->middleware('throttle:20,1');
});

/*
|--------------------------------------------------------------------------
| Logged-in (koi bhi role)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::put('me', [AuthController::class, 'update']);
    Route::post('me/avatar', [ProfileController::class, 'updateAvatar']);
    Route::delete('me/avatar', [ProfileController::class, 'destroyAvatar']);

    Route::get('courses/{slug}/lessons/{lesson}/preview', [PublicPreviewController::class, 'show'])->whereNumber('lesson');

  
});

/*
|--------------------------------------------------------------------------
| Admin only
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::apiResource('categories', AdminCategoryController::class);

    Route::get('courses', [AdminCourseController::class, 'index']);
    Route::get('courses/{course}', [AdminCourseController::class, 'show']);
    Route::post('courses/{course}/approve', [AdminCourseController::class, 'approve']);
    Route::post('courses/{course}/reject', [AdminCourseController::class, 'reject']);

    Route::get('orders', [AdminOrderController::class, 'index']);
    Route::get('orders/{order}', [AdminOrderController::class, 'show']);

    Route::get('users', [AdminUserController::class, 'index']);
    Route::patch('users/{user}/status', [AdminUserController::class, 'updateStatus']);

    Route::get('reviews', [AdminReviewController::class, 'index']);
    Route::patch('reviews/{review}/hide', [AdminReviewController::class, 'hide']);

    Route::get('stats', AdminStatsController::class);
    Route::get('reports/sales', SalesReportController::class);

    Route::post('instructors', [AdminInstructorController::class, 'store'])->middleware('throttle:20,1');

    Route::apiResource('coupons', AdminCouponController::class)->except(['show']);

    // Contact messages inbox
    Route::get('contact-messages', [AdminContactMessageController::class, 'index']);
    Route::get('contact-messages/unread-count', [AdminContactMessageController::class, 'unreadCount']);
    Route::post('contact-messages/read-all', [AdminContactMessageController::class, 'markAllRead']);
    Route::patch('contact-messages/{contactMessage}', [AdminContactMessageController::class, 'update'])->whereNumber('contactMessage');
    Route::delete('contact-messages/{contactMessage}', [AdminContactMessageController::class, 'destroy'])->whereNumber('contactMessage');
    Route::get('seo/pages', [AdminSeoPageController::class, 'index']);
Route::put('seo/pages/{key}', [AdminSeoPageController::class, 'update'])->where('key', '[a-z0-9-]+');
Route::post('contact-messages/{contactMessage}/reply', [AdminContactMessageController::class, 'reply'])
    ->middleware('throttle:20,1')
    ->whereNumber('contactMessage');
});

/*
|--------------------------------------------------------------------------
| Instructor + Admin: course builder
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:instructor,admin'])->prefix('instructor')->name('instructor.')->group(function () {
    Route::apiResource('courses', InstructorCourseController::class);
    Route::post('courses/{course}/thumbnail', [InstructorCourseController::class, 'thumbnail']);

    Route::put('courses/{course}/sections/reorder', [InstructorSectionController::class, 'reorder']);
    Route::apiResource('courses.sections', InstructorSectionController::class)->shallow();

    Route::put('sections/{section}/lessons/reorder', [InstructorLessonController::class, 'reorder']);
    Route::apiResource('sections.lessons', InstructorLessonController::class)->shallow();

    Route::apiResource('lessons.resources', InstructorAttachmentController::class)->shallow()->only(['index', 'store', 'destroy']);

    Route::post('courses/{course}/submit', CourseSubmissionController::class);
    Route::get('courses/{course}/students', [InstructorCourseStudentController::class, 'index'])->whereNumber('course');

    Route::post('lessons/{lesson}/video', [LessonVideoController::class, 'store']);
    Route::post('lessons/{lesson}/video/sync', [LessonVideoController::class, 'sync']);
    Route::delete('lessons/{lesson}/video', [LessonVideoController::class, 'destroy']);
});



/*
|--------------------------------------------------------------------------
| Student area (role middleware se blocked users bhi rukte hain)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:student,instructor,admin'])->group(function () {
    // Email verify hona zaroori (sirf student par lagta hai, admin/instructor exempt)
    Route::post('courses/{course}/enroll', FreeEnrollmentController::class)->middleware(RequireVerifiedEmail::class);
    Route::post('checkout', CheckoutController::class)->middleware(['throttle:10,1', RequireVerifiedEmail::class]);

    // Payment verify par verified-email check nahi: paisa kat chuka ho to enrollment honi hi chahiye
    Route::post('orders/{order}/verify', PaymentVerifyController::class)->middleware('throttle:30,1');

    Route::post('email/resend', [EmailVerificationController::class, 'resend'])->middleware('throttle:3,5');

    // My learning + progress
    Route::get('my-learning', [MyLearningController::class, 'index']);
    Route::get('my-learning/{courseId}', [MyLearningController::class, 'show'])->whereNumber('courseId');
    Route::post('lessons/{lesson}/progress', ProgressController::class)->whereNumber('lesson')->middleware('throttle:60,1');

    // Orders
    Route::get('orders', [StudentOrderController::class, 'index']);
    Route::get('orders/{order}', [StudentOrderController::class, 'show'])->whereNumber('order');

    // Cart
    Route::get('cart', [CartController::class, 'index']);
    Route::post('cart/items', [CartController::class, 'store']);
    Route::delete('cart/items/{courseId}', [CartController::class, 'destroy'])->whereNumber('courseId');

    // Reviews
    Route::get('courses/{course}/my-review', [StudentReviewController::class, 'mine']);
    Route::post('courses/{course}/reviews', [StudentReviewController::class, 'store'])->whereNumber('course')->middleware('throttle:10,1');
    Route::put('reviews/{review}', [StudentReviewController::class, 'update'])->whereNumber('review');
    Route::delete('reviews/{review}', [StudentReviewController::class, 'destroy'])->whereNumber('review');

    // Resources
    Route::post('resources/{resource}/download-link', [ResourceDownloadController::class, 'link'])->middleware('throttle:30,1');


    Route::post('auth/otp/verify', [LoginOtpController::class, 'verify'])->middleware('throttle:10,1');
    Route::post('auth/otp/resend', [LoginOtpController::class, 'resend'])->middleware('throttle:5,1');
    // Wishlist
    Route::get('wishlist', [WishlistController::class, 'index']);
    Route::get('wishlist/ids', [WishlistController::class, 'ids']);
    Route::post('wishlist/{courseId}', [WishlistController::class, 'store'])->whereNumber('courseId');
    Route::delete('wishlist/{courseId}', [WishlistController::class, 'destroy'])->whereNumber('courseId');

    // Certificates
    Route::post('courses/{courseId}/certificate', [CertificateController::class, 'claim'])->whereNumber('courseId');
    Route::get('certificates/{code}/download', [CertificateController::class, 'download']);
    Route::get('lessons/{lesson}/stream', [LessonStreamController::class, 'show'])
    ->whereNumber('lesson')
    ->middleware('throttle:120,1');
});