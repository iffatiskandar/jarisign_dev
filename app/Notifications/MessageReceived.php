<?php

namespace App\Notifications;

use App\Models\Message;
use App\Models\Thread;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class MessageReceived extends Notification
{
    public function __construct(public Thread $thread, public Message $message) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $this->message->loadMissing('sender:id,name');

        return [
            'kind' => 'message',
            'thread_id' => $this->thread->id,
            'subject' => $this->thread->subject,
            'sender_name' => $this->message->sender?->name ?? 'Someone',
            'body' => Str::limit($this->message->body, 160),
        ];
    }
}
