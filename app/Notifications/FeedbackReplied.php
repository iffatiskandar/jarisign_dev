<?php

namespace App\Notifications;

use App\Models\Feedback;
use Illuminate\Notifications\Notification;

class FeedbackReplied extends Notification
{
    public function __construct(public Feedback $feedback) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'feedback',
            'feedback_id' => $this->feedback->id,
            'subject' => $this->feedback->subject,
            'reply' => $this->feedback->reply,
        ];
    }
}
