<?php

namespace App\Notifications;

use App\Models\ModuleAssignment;
use Illuminate\Notifications\Notification;

class AssignmentAssigned extends Notification
{
    public function __construct(public ModuleAssignment $assignment) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $this->assignment->loadMissing(['module:id,title', 'classRoom:id,name']);

        return [
            'kind' => 'assignment',
            'assignment_id' => $this->assignment->id,
            'module_title' => $this->assignment->module?->title ?? 'Module',
            'class_name' => $this->assignment->classRoom?->name,
            'due_date' => $this->assignment->due_at?->toDateString(),
        ];
    }
}
