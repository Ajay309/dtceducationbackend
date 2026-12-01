<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
protected $fillable = ['name', 'email', 'phone', 'subject', 'message', 'ip', 'is_read', 'reply_message', 'replied_at', 'replied_by'];

protected $casts = ['is_read' => 'boolean', 'replied_at' => 'datetime'];
}