<?php

namespace App\Livewire\Student;

use App\Enums\Role;
use App\Models\Announcement;
use App\Models\Attempt;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\Feedback;
use App\Models\Invite;
use App\Models\Module;
use App\Models\ModuleAssignment;
use App\Models\SrsCard;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Dashboard extends Component
{
    public string $moduleId = '';

    public string $subject = '';

    public string $body = '';

    public string $joinCode = '';

    public function joinClass(): void
    {
        $user = auth()->user();
        abort_unless($user->role === Role::Student, 403);

        $code = strtoupper(trim($this->joinCode));
        if ($code === '') {
            $this->addError('joinCode', 'Enter a class or invite code.');

            return;
        }

        $invite = Invite::where('code', $code)
            ->whereNull('used_at')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->with('classRoom')
            ->first();
        $class = $invite?->classRoom ?? ClassRoom::where('code', $code)->first();

        if (! $class) {
            $this->addError('joinCode', 'No class matches that code.');

            return;
        }

        ClassMember::firstOrCreate(
            ['class_id' => $class->id, 'student_id' => $user->id],
            ['status' => 'active', 'joined_at' => now()],
        );
        $invite?->update(['used_at' => now()]);

        $this->reset('joinCode');
        session()->flash('status', 'Joined '.$class->name.'.');
    }

    public function submitFeedback(): void
    {
        $this->authorize('create', Feedback::class);

        $data = $this->validate([
            'moduleId' => ['nullable', 'integer', Rule::exists('modules', 'id')->where('is_published', true)],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        // Only modules the student can actually view may receive feedback.
        if (! empty($data['moduleId'])) {
            $module = Module::find($data['moduleId']);
            abort_unless($module !== null && auth()->user()->can('view', $module), 403);
        }

        Feedback::create([
            'author_id' => auth()->id(),
            'module_id' => $data['moduleId'] ?: null,
            'subject' => $data['subject'] ?: null,
            'body' => $data['body'],
            'status' => 'open',
        ]);

        $this->reset('moduleId', 'subject', 'body');
        session()->flash('status', 'Feedback submitted.');
    }

    public function deleteFeedback(int $id): void
    {
        $feedback = Feedback::findOrFail($id);
        $this->authorize('delete', $feedback);
        $feedback->delete();

        session()->flash('status', 'Feedback deleted.');
    }

    public function render()
    {
        $user = auth()->user();

        if ($user->role === Role::Teacher || $user->isAdmin()) {
            return $this->staffDashboard($user);
        }

        $assignments = collect();
        $myFeedback = collect();
        $modules = collect();
        $announcements = collect();
        $onboarded = true;
        $dueCount = 0;
        $nodes = [];

        if ($user->role === Role::Student) {
            $classIds = $user->memberships()->where('status', 'active')->pluck('class_id');

            $assignments = ModuleAssignment::query()
                ->where(function ($query) use ($user, $classIds) {
                    $query->where('student_id', $user->id)->orWhereIn('class_id', $classIds);
                })
                ->with(['module', 'classRoom'])
                ->orderBy('due_at')
                ->get()
                ->filter(fn (ModuleAssignment $assignment) => $assignment->module !== null);

            $myFeedback = Feedback::where('author_id', $user->id)->with('module')->latest('id')->get();
            $modules = Module::where('is_published', true)->with('items.sign')->orderBy('level')->orderBy('position')->orderBy('id')->get();
            $announcements = Announcement::query()
                ->whereNotNull('published_at')
                ->whereIn('class_id', $classIds)
                ->with('classRoom:id,name')
                ->latest('published_at')
                ->limit(10)
                ->get();
            $onboarded = (bool) $user->studentProfile?->hasCompletedOnboarding();
            $dueCount = SrsCard::where('user_id', $user->id)->where('due_at', '<=', now())->count();
            $nodes = $this->constellationNodes($user, $modules);
        }

        return view('livewire.student.dashboard', [
            'assignments' => $assignments,
            'myFeedback' => $myFeedback,
            'modules' => $modules,
            'announcements' => $announcements,
            'onboarded' => $onboarded,
            'dueCount' => $dueCount,
            'nodes' => $nodes,
        ])->layout('components.layouts.app', ['title' => 'Dashboard — JariSign']);
    }

    private function staffDashboard(User $user)
    {
        $isAdmin = $user->isAdmin();

        $classIds = ClassRoom::query()
            ->when(! $isAdmin, fn ($query) => $query->where('teacher_id', $user->id))
            ->pluck('id');

        $studentIds = $isAdmin
            ? null
            : ClassMember::query()
                ->whereIn('class_id', $classIds)
                ->where('status', 'active')
                ->pluck('student_id')
                ->unique()
                ->values();

        $studentCount = $isAdmin
            ? User::where('role', Role::Student)->count()
            : $studentIds->count();

        $moduleCount = Module::query()
            ->when(! $isAdmin, fn ($query) => $query->where('created_by', $user->id))
            ->count();

        $openFeedbackCount = Feedback::query()
            ->where('status', 'open')
            ->with(['author', 'module'])
            ->get()
            ->filter(fn (Feedback $item) => $user->can('view', $item))
            ->count();

        $recentAttempts = Attempt::query()
            ->with(['user:id,name', 'module:id,title'])
            ->where('status', 'completed')
            ->when(! $isAdmin, fn ($query) => $query->whereIn('user_id', $studentIds))
            ->latest('completed_at')
            ->limit(5)
            ->get();

        $stats = [
            ['label' => 'Classes', 'value' => $classIds->count(), 'hint' => $isAdmin ? 'All classes' : 'Classes you teach', 'url' => route('teach.classes')],
            ['label' => 'Students', 'value' => $studentCount, 'hint' => $isAdmin ? 'All student accounts' : 'Active in your classes', 'url' => route('teach.students')],
            ['label' => 'Modules', 'value' => $moduleCount, 'hint' => $isAdmin ? 'All modules' : 'Created by you', 'url' => route('teach.modules')],
            ['label' => 'Open feedback', 'value' => $openFeedbackCount, 'hint' => 'Awaiting reply', 'url' => route('teach.feedback')],
        ];

        $managementRoutes = $isAdmin
            ? ['admin.teachers' => 'Teachers', 'teach.classes' => 'Classes', 'teach.students' => 'Students', 'teach.modules' => 'Modules', 'teach.assignments' => 'Assignments', 'teach.announcements' => 'Announcements', 'teach.feedback' => 'Feedback', 'teach.debug' => 'Debug']
            : ['teach.classes' => 'Classes', 'teach.students' => 'Students', 'teach.modules' => 'Modules', 'teach.assignments' => 'Assignments', 'teach.announcements' => 'Announcements', 'teach.feedback' => 'Feedback', 'teach.debug' => 'Debug'];

        return view('livewire.teach.staff-dashboard', [
            'isAdmin' => $isAdmin,
            'isVerifiedTeacher' => $user->role !== Role::Teacher || $user->isVerifiedTeacher(),
            'pendingTeacherCount' => $isAdmin ? TeacherProfile::whereNull('verified_at')->count() : 0,
            'stats' => $stats,
            'recentAttempts' => $recentAttempts,
            'managementRoutes' => $managementRoutes,
        ])->layout('components.layouts.app', ['title' => 'Dashboard — JariSign']);
    }

    /**
     * Constellation nodes: modules as stars, mastered when best attempt reaches the unlock threshold,
     * available when the previous module is mastered, otherwise locked.
     */
    private function constellationNodes($user, $modules): array
    {
        $best = Attempt::query()
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->whereNotNull('module_id')
            ->selectRaw('module_id, max(score) as best')
            ->groupBy('module_id')
            ->pluck('best', 'module_id');

        $nodes = [];
        foreach ($modules as $module) {
            $score = isset($best[$module->id]) ? (float) $best[$module->id] : null;
            $threshold = max((int) $module->unlock_threshold, 1);
            $mastered = $score !== null && $score >= $threshold;
            $sign = $module->items->first()?->sign;
            $nodes[] = [
                'id' => $module->id,
                'title' => $module->title,
                'level' => $module->level,
                'kind' => $sign?->category,
                'gloss' => $sign?->gloss ?? $module->title,
                'state' => $mastered ? 'mastered' : ($module->isUnlockedFor($user) ? 'available' : 'locked'),
                'score' => $score,
                'threshold' => $threshold,
                'url' => route('learn.modules.play', $module),
            ];
        }

        return $nodes;
    }
}
