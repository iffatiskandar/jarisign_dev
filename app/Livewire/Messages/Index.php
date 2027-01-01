<?php

namespace App\Livewire\Messages;

use App\Enums\Role;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\Message;
use App\Models\Thread;
use App\Models\User;
use App\Notifications\MessageReceived;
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
            'newClassId' => ['required', 'string'],
            'newSubject' => ['required', 'string', 'max:255'],
            'newBody' => ['required', 'string', 'max:2000'],
        ]);

        if ($data['newClassId'] === 'system') {
            abort_unless($user->isAdmin(), 403);
            $classId = null;
        } else {
            $class = ClassRoom::find($data['newClassId']);
            if (! $class) {
                $this->addError('newClassId', 'Choose a valid audience.');

                return;
            }
            abort_unless($this->canUseClass($user, $class), 403);
            $classId = $class->id;
        }

        $thread = Thread::create([
            'class_id' => $classId,
            'scope' => $classId === null ? 'system' : 'class',
            'created_by' => $user->id,
            'subject' => $data['newSubject'],
        ]);
        $message = $thread->messages()->create([
            'sender_id' => $user->id,
            'body' => $data['newBody'],
        ]);
        $this->notifyThread($thread, $message, $user);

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
        $message = $thread->messages()->create([
            'sender_id' => $user->id,
            'body' => $data['replyBody'],
        ]);
        $this->notifyThread($thread, $message, $user);

        $this->reset('replyBody');
        session()->flash('status', 'Message sent.');
    }

    private function notifyThread(Thread $thread, Message $message, User $sender): void
    {
        if ($thread->class_id === null) {
            $recipients = User::whereIn('role', [Role::Student, Role::Teacher])->get();
        } else {
            $class = ClassRoom::with('teacher')->find($thread->class_id);
            if (! $class) {
                return;
            }
            $recipients = $class->members()->where('status', 'active')->with('student')->get()
                ->map(fn (ClassMember $member) => $member->student)
                ->push($class->teacher)
                ->filter()
                ->unique('id');
        }

        $recipients
            ->reject(fn (User $user) => $user->id === $sender->id)
            ->each(fn (User $user) => $user->notify(new MessageReceived($thread, $message)));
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
        if ($user->isAdmin()) {
            return true;
        }

        if ($thread->scope === 'system') {
            return $thread->class_id === null
                && in_array($user->role, [Role::Student, Role::Teacher], true);
        }

        if ($thread->class_id === null) {
            return false;
        }

        if ($user->role === Role::Teacher) {
            return $thread->classRoom?->teacher_id === $user->id;
        }

        if ($user->role === Role::Student) {
            return $thread->classRoom !== null
                && $thread->classRoom->members()
                    ->where('student_id', $user->id)
                    ->where('status', 'active')
                    ->exists();
        }

        return false;
    }

    private function visibleThreads(User $user)
    {
        return Thread::query()
            ->when(! $user->isAdmin(), function ($query) use ($user) {
                if ($user->role === Role::Student) {
                    $query->where(fn ($inner) => $inner
                        ->where(fn ($system) => $system
                            ->where('scope', 'system')
                            ->whereNull('class_id'))
                        ->orWhere(fn ($classThread) => $classThread
                            ->where('scope', 'class')
                            ->whereHas('classRoom', fn ($class) => $class
                                ->whereHas('members', fn ($members) => $members
                                    ->where('student_id', $user->id)
                                    ->where('status', 'active')))));
                } elseif ($user->role === Role::Teacher) {
                    $query->where(fn ($inner) => $inner
                        ->where(fn ($system) => $system
                            ->where('scope', 'system')
                            ->whereNull('class_id'))
                        ->orWhere(fn ($classThread) => $classThread
                            ->where('scope', 'class')
                            ->whereHas('classRoom', fn ($class) => $class
                                ->where('teacher_id', $user->id))));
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
