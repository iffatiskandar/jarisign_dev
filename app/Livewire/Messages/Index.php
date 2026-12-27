<?php

namespace App\Livewire\Messages;

use App\Enums\Role;
use App\Models\ClassRoom;
use App\Models\Message;
use App\Models\Thread;
use App\Models\User;
use Livewire\Component;

class Index extends Component
{
    public ?int $activeId = null;

    public string $newClassId = '';

    public string $newSubject = '';

    public string $newBody = '';

    public string $replyBody = '';

    public function mount(): void
    {
        abort_unless(in_array(auth()->user()->role, [Role::Student, Role::Teacher, Role::Admin], true), 403);
    }

    public function openThread(int $id): void
    {
        $thread = Thread::findOrFail($id);
        abort_unless($this->canViewThread($thread, auth()->user()), 403);

        $this->activeId = $thread->id;
        $this->replyBody = '';
        Message::where('thread_id', $thread->id)
            ->where('sender_id', '!=', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function closeThread(): void
    {
        $this->activeId = null;
        $this->replyBody = '';
    }

    public function createThread(): void
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, [Role::Student, Role::Teacher, Role::Admin], true), 403);

        $data = $this->validate([
            'newClassId' => ['required', 'integer', 'exists:classes,id'],
            'newSubject' => ['required', 'string', 'max:255'],
            'newBody' => ['required', 'string', 'max:2000'],
        ]);

        $class = ClassRoom::findOrFail($data['newClassId']);
        abort_unless($this->canUseClass($user, $class), 403);

        $thread = Thread::create([
            'class_id' => $class->id,
            'created_by' => $user->id,
            'subject' => $data['newSubject'],
        ]);
        $thread->messages()->create([
            'sender_id' => $user->id,
            'body' => $data['newBody'],
        ]);

        $this->reset('newClassId', 'newSubject', 'newBody');
        $this->activeId = $thread->id;
        session()->flash('status', 'Thread started.');
    }

    public function reply(): void
    {
        $user = auth()->user();
        $thread = $this->activeId ? Thread::find($this->activeId) : null;
        if (! $thread) {
            $this->addError('replyBody', 'Open a thread first.');

            return;
        }
        abort_unless($this->canViewThread($thread, $user), 403);

        $data = $this->validate(['replyBody' => ['required', 'string', 'max:2000']]);
        $thread->messages()->create([
            'sender_id' => $user->id,
            'body' => $data['replyBody'],
        ]);

        $this->reset('replyBody');
        session()->flash('status', 'Message sent.');
    }

    private function canUseClass(User $user, ClassRoom $class): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        if ($user->role === Role::Teacher) {
            return $user->isVerifiedTeacher() && $class->teacher_id === $user->id;
        }

        return $user->role === Role::Student
            && $class->members()->where('student_id', $user->id)->where('status', 'active')->exists();
    }

    private function canViewThread(Thread $thread, User $user): bool
    {
        if ($user->isAdmin() || $thread->created_by === $user->id) {
            return true;
        }

        if ($user->role === Role::Teacher) {
            return $thread->classRoom?->teacher_id === $user->id;
        }

        // Students also see threads started by the teacher of a class they are in; their own threads stay private to them.
        if ($user->role === Role::Student
            && $thread->creator?->role === Role::Teacher
            && $thread->classRoom !== null
            && $thread->classRoom->members()
                ->where('student_id', $user->id)
                ->where('status', 'active')
                ->exists()) {
            return true;
        }

        return false;
    }

    private function visibleThreads(User $user)
    {
        return Thread::query()
            ->when(! $user->isAdmin(), function ($query) use ($user) {
                if ($user->role === Role::Student) {
                    // Own threads, or threads created by the teacher of a class the student is in.
                    $query->where(fn ($inner) => $inner
                        ->where('created_by', $user->id)
                        ->orWhere(fn ($teacherThread) => $teacherThread
                            ->whereHas('creator', fn ($creator) => $creator->where('role', Role::Teacher))
                            ->whereHas('classRoom', fn ($class) => $class
                                ->whereHas('members', fn ($members) => $members
                                    ->where('student_id', $user->id)
                                    ->where('status', 'active')))));
                } elseif ($user->role === Role::Teacher) {
                    $query->where(fn ($inner) => $inner
                        ->where('created_by', $user->id)
                        ->orWhereHas('classRoom', fn ($class) => $class->where('teacher_id', $user->id)));
                } else {
                    $query->whereRaw('1 = 0');
                }
            });
    }

    public function render()
    {
        $user = auth()->user();
        $threads = $this->visibleThreads($user)
            ->with(['classRoom:id,name,teacher_id', 'creator:id,name'])
            ->withCount('messages')
            ->latest('id')
            ->get();

        $activeThread = null;
        if ($this->activeId !== null) {
            $candidate = Thread::with([
                'classRoom:id,name,teacher_id',
                'creator:id,name',
                'messages' => fn ($query) => $query->with('sender:id,name')->orderBy('id'),
            ])->find($this->activeId);
            if ($candidate && $this->canViewThread($candidate, $user)) {
                $activeThread = $candidate;
            }
        }

        $classes = ClassRoom::query()
            ->when(! $user->isAdmin(), function ($query) use ($user) {
                if ($user->role === Role::Teacher) {
                    $query->where('teacher_id', $user->id);
                } elseif ($user->role === Role::Student) {
                    $query->whereHas('members', fn ($members) => $members
                        ->where('student_id', $user->id)
                        ->where('status', 'active'));
                } else {
                    $query->whereRaw('1 = 0');
                }
            })
            ->orderBy('name')
            ->get();

        return view('livewire.messages.index', [
            'threads' => $threads,
            'activeThread' => $activeThread,
            'classes' => $classes,
        ])->layout('components.layouts.app', ['title' => 'Messages — JariSign']);
    }
}
