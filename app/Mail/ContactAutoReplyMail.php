<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class ContactAutoReplyMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public ContactMessage $contactMessage)
    {
    }

    public function envelope(): Envelope
    {
        $support = config('lms.contact_email');

        return new Envelope(
            subject: 'We received your message',
            replyTo: $support ? [new Address($support, config('app.name'))] : [],
        );
    }

    // Auto-reply loop se bachne ke liye (samne wala auto-responder is mail ka jawab nahi dega)
    public function headers(): Headers
    {
        return new Headers(text: ['Auto-Submitted' => 'auto-generated']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.contact-auto-reply');
    }
}