<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Mail\ContactReplyMail;
use Illuminate\Support\Facades\Mail;

class ContactMessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'filter' => ['nullable', 'in:all,unread,read'],
            'q'      => ['nullable', 'string', 'max:100'],
        ]);

        $query = ContactMessage::query()->latest('id');

        match ($request->input('filter')) {
            'unread' => $query->where('is_read', false),
            'read'   => $query->where('is_read', true),
            default  => null,
        };

        if ($term = trim((string) $request->input('q'))) {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $query->where(function ($w) use ($like) {
                $w->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('subject', 'like', $like);
            });
        }

        $page = $query->paginate(15);

        return response()->json([
            'data' => $page->getCollection()->map(fn ($m) => $this->row($m))->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page'    => $page->lastPage(),
                'total'        => $page->total(),
            ],
            'unread' => $this->unread(),
        ]);
    }

    public function unreadCount(): JsonResponse
    {
        return response()->json(['unread' => $this->unread()]);
    }

    public function reply(Request $request, ContactMessage $contactMessage): JsonResponse
{
    $data = $request->validate(['body' => ['required', 'string', 'min:5', 'max:5000']]);

    try {
        Mail::to($contactMessage->email)->send(new ContactReplyMail($contactMessage, $data['body']));
    } catch (\Throwable $e) {
        report($e);

        return response()->json(['message' => 'Email could not be sent. Please check mail settings and try again.'], 502);
    }

    $contactMessage->update([
        'reply_message' => $data['body'],
        'replied_at'    => now(),
        'replied_by'    => $request->user()->id,
        'is_read'       => true,
    ]);

    return response()->json(['data' => $this->row($contactMessage), 'unread' => $this->unread()]);
}

    public function update(Request $request, ContactMessage $contactMessage): JsonResponse
    {
        $request->validate(['is_read' => ['required', 'boolean']]);

        $contactMessage->update(['is_read' => $request->boolean('is_read')]);

        return response()->json(['data' => $this->row($contactMessage), 'unread' => $this->unread()]);
    }

    public function markAllRead(): JsonResponse
    {
        ContactMessage::where('is_read', false)->update(['is_read' => true]);

        return response()->json(['message' => 'All messages marked as read.', 'unread' => 0]);
    }

    public function destroy(ContactMessage $contactMessage): JsonResponse
    {
        $contactMessage->delete();

        return response()->json(['message' => 'Message deleted.', 'unread' => $this->unread()]);
    }

    private function unread(): int
    {
        return ContactMessage::where('is_read', false)->count();
    }

    private function row(ContactMessage $m): array
    {
        return [
            'id'         => $m->id,
            'name'       => $m->name,
            'email'      => $m->email,
            'phone'      => $m->phone,
            'subject'    => $m->subject,
            'message'    => $m->message,
            'is_read'    => $m->is_read,
            'created_at' => $m->created_at?->toIso8601String(),
            'reply_message' => $m->reply_message,
            'replied_at'    => $m->replied_at?->toIso8601String(),
        ];
    }
}