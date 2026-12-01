<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Course;
use App\Services\CertificateService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    private function verifyUrl(Certificate $cert): string
    {
        return rtrim(config('lms.frontend_url'), '/') . '/verify/' . $cert->code;
    }

    // Course complete hai to certificate banao (ya purana wapas do)
    public function claim(Request $request, int $courseId, CertificateService $service): JsonResponse
    {
        $course = Course::findOrFail($courseId);
        $cert = $service->issue($request->user(), $course);

        return response()->json([
            'data' => [
                'code'         => $cert->code,
                'issued_at'    => $cert->issued_at->toDateString(),
                'course_title' => $course->title,
                'verify_url'   => $this->verifyUrl($cert),
            ],
        ]);
    }

    // Sirf owner download kar sakta hai
    public function download(Request $request, string $code)
    {
        $cert = Certificate::where('code', $code)
            ->where('user_id', $request->user()->id)
            ->with(['user', 'course.instructor'])
            ->firstOrFail();

        $pdf = Pdf::loadView('certificates.pdf', [
            'studentName' => $cert->user->name,
            'courseTitle' => $cert->course->title,
            'instructor'  => $cert->course->instructor?->name ?? 'DTC Education',
            'issuedOn'    => $cert->issued_at->format('d F Y'),
            'code'        => $cert->code,
            'verifyUrl'   => $this->verifyUrl($cert),
        ])->setPaper('a4', 'landscape');

        return $pdf->download("DTC-Certificate-{$cert->code}.pdf");
    }

    // Public: koi bhi code se verify kar sakta hai (email wagairah nahi dikhate)
    public function verify(string $code): JsonResponse
    {
        $cert = Certificate::where('code', strtoupper($code))
            ->with(['user:id,name', 'course.instructor'])
            ->first();

        if (!$cert) {
            return response()->json(['valid' => false, 'message' => 'Certificate not found.'], 404);
        }

        return response()->json([
            'valid' => true,
            'data'  => [
                'code'         => $cert->code,
                'student_name' => $cert->user->name,
                'course_title' => $cert->course->title,
                'instructor'   => $cert->course->instructor?->name ?? 'DTC Education',
                'issued_at'    => $cert->issued_at->toDateString(),
            ],
        ]);
    }
}