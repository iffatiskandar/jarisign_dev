<?php

namespace App\Livewire\Student;

use App\Enums\Role;
use App\Models\Attempt;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\Feedback;
use App\Models\Module;
use App\Models\ModuleAssignment;
use App\Models\TeacherProfile;
use App\Models\User;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $user = auth()->user();

        if ($user->role === Role::Teacher || $user->isAdmin()) {
            return $this->staffDashboard($user);
        }

        $assignments = collect();
        $onboarded = true;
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

            $onboarded = (bool) $user->studentProfile?->hasCompletedOnboarding();

            $modules = Module::where('is_published', true)
                ->with('items.sign')
                ->orderBy('level')
                ->orderBy('position')
                ->orderBy('id')
                ->get();

            $nodes = $this->progressNodes($user, $modules);
        }

        return view('livewire.student.dashboard', [
            'assignments' => $assignments,
            'onboarded' => $onboarded,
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
     * Progress nodes: modules are mastered when the best attempt reaches the unlock threshold,
     * unlocked when the previous module is mastered, and locked otherwise.
     */
    private function progressNodes($user, $modules): array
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
