<?php

namespace App\Livewire\Teach;

use App\Models\Announcement;
use Livewire\Component;

class AnnouncementShow extends Component
{
    public Announcement $announcement;

    public function mount(Announcement $announcement): void
    {
        $this->authorize('view', $announcement);
        $announcement->load(['classRoom:id,name', 'author:id,name']);

        $this->announcement = $announcement;
    }

    public function render()
    {
        return view('livewire.teach.announcement-show')
            ->layout('components.layouts.app', ['title' => $this->announcement->title.' — JariSign']);
    }
}
