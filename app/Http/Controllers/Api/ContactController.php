<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactMessageRequest;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use App\Mail\ContactAutoReplyMail;
use Illuminate\Support\Facades\Cache;

class ContactController extends Controller
{
    public function store(StoreContactMessageRequest $request): JsonResponse
    {
        // Honeypot bhara hai = bot. Save nahi karte, par usse success hi dikhate hain.
        if ($request->filled('website')) {
            return $this->ok();
        }

        $message = ContactMessage::create(array_merge(
            $request->safe()->only(['name', 'email', 'phone', 'subject', 'message']),
            ['ip' => $request->ip()]
        ));

        $this->notify($message);
$this->autoReply($message);

        return $this->ok();
    }

    private function ok(): JsonResponse
    {
        return response()->json(['message' => 'Thanks! We have received your message.'], 201);
    }

    // Email fail ho to bhi user ko error nahi dikhana, message DB mein safe hai
    private function notify(ContactMessage $m): void
    {
        $to = config('lms.contact_email') ?: config('mail.from.address');
        if (! $to) {
            return;
        }

        $subject = trim(preg_replace('/\s+/', ' ', $m->subject)); // newline hata do (header injection)

        $body = "Name: {$m->name}\nEmail: {$m->email}\nPhone: " . ($m->phone ?: '-') . "\nIP: {$m->ip}\n\n{$m->message}";

        try {
            Mail::raw($body, function ($mail) use ($m, $to, $subject) {
                $mail->to($to)
                    ->replyTo($m->email, $m->name)
                    ->subject('[DTC Contact] ' . $subject);
            });
        } catch (\Throwable $e) {
            report($e);
        }
    }

    // User ko "message mil gaya" wali mail. Fail ho to bhi form ka response kharab nahi hona chahiye.
private function autoReply(ContactMessage $m): void
{
    if (! config('lms.contact_auto_reply')) {
        return;
    }

    // Ek email par din mein sirf ek auto-reply (kisi aur ka email daal ke spam na karwa sake)
    $key = 'contact-autoreply:' . sha1(strtolower($m->email));
    if (! Cache::add($key, 1, now()->addDay())) {
        return;
    }

    try {
        Mail::to($m->email)->send(new ContactAutoReplyMail($m));
    } catch (\Throwable $e) {
        Cache::forget($key); // mail gayi nahi, to agli baar dobara try ho sake
        report($e);
    }
}
}