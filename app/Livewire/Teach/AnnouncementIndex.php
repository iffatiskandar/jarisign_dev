<?php

namespace App\Livewire\Teach;

use App\Models\Announcement;
use App\Models\ClassRoom;
use Livewire\Component;

class AnnouncementIndex extends Component
{
    public ?int $editingId = null;

    public string $classId = '';

    public string $title = '';

    public string $body = '';

    public bool $publish = true;

    public function mount(): void
    {
        $this->authorize('viewAny', Announcement::class);
    }

    public function edit(int $id): void
    {
        $announcement = Announcement::findOrFail($id);
        $this->authorize('update', $announcement);

        $this->editingId = $announcement->id;
        $this->classId = (string) $announcement->class_id;
        $this->title = $announcement->title;
        $this->body = $announcement->body;
        $this->publish = $announcement->published_at !== null;
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'classId', 'title', 'body', 'publish');
        $this->publish = true;
    }

    public function save(): void
    {
        $announcement = $this->editingId ? Announcement::findOrFail($this->editingId) : null;
        $this->authorize($announcement ? 'update' : 'create', $announcement ?? Announcement::class);

        $data = $this->validate([
            'classId' => ['required', 'integer', 'exists:classes,id'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'publish' => ['boolean'],
        ]);

        $class = ClassRoom::findOrFail($data['classId']);
        $this->authorize('update', $class);

        $values = [
            'class_id' => $class->id,
            'title' => $data['title'],
            'body' => $data['body'],
            'published_at' => $data['publish'] ? ($announcement?->published_at ?? now()) : null,
        ];

        if ($announcement) {
            $announcement->update($values);
        } else {
            $class->announcements()->create($values + ['author_id' => auth()->id()]);
        }

        $this->cancel();
        session()->flash('status', 'Announcement saved.');
    }

    public function delete(int $id): void
    {
        $announcement = Announcement::findOrFail($id);
        $this->authorize('delete', $announcement);
        $announcement->delete();

        session()->flash('status', 'Announcement deleted.');
    }

    public function render()
    {
        $user = auth()->user();

        $classes = ClassRoom::query()
            ->when(! $user->isAdmin(), fn ($query) => $query->where('teacher_id', $user->id))
            ->orderBy('name')
            ->get();

        $announcements = Announcement::query()
            ->when(! $user->isAdmin(), fn ($query) => $query->whereHas('classRoom', fn ($c) => $c->where('teacher_id', $user->id)))
            ->with('classRoom')
            ->latest('id')
            ->get();

        return view('livewire.teach.announcement-index', [
            'classes' => $classes,
            'announcements' => $announcements,
        ])->layout('components.layouts.app', ['title' => 'Announcements — BIM Constellation']);
    }
}
