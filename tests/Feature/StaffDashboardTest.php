<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Student\Dashboard;
use App\Models\Attempt;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\Feedback;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StaffDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function makeClass(User $teacher, string $name): ClassRoom
    {
        return ClassRoom::create([
            'teacher_id' => $teacher->id,
            'name' => $name,
            'code' => ClassRoom::newCode(),
        ]);
    }

    private function makeModule(User $teacher, string $title, string $slug): Module
    {
        return Module::create([
            'title' => $title,
            'slug' => $slug,
            'position' => 1,
            'is_published' => true,
            'created_by' => $teacher->id,
        ]);
    }

    private function addMember(ClassRoom $class, User $student): void
    {
        ClassMember::create([
            'class_id' => $class->id,
            'student_id' => $student->id,
            'status' => 'active',
            'joined_at' => now(),
        ]);
    }

    private function attempt(User $student, Module $module, int $score): Attempt
    {
        return Attempt::create([
            'user_id' => $student->id,
            'module_id' => $module->id,
            'score' => $score,
            'passed' => $score >= 80,
            'status' => 'completed',
            'model_version' => 'static-mlp-int8-v1',
            'started_at' => now()->subMinutes(5),
            'completed_at' => now(),
        ]);
    }

    private function statsByLabel(array $stats): array
    {
        return collect($stats)->keyBy('label')->map(fn ($stat) => $stat['value'])->all();
    }

    public function test_teacher_dashboard_shows_only_their_classes_students_feedback_and_attempts(): void
    {
        $teacher = User::factory()->teacher()->create();
        $otherTeacher = User::factory()->teacher()->create();

        $myClass = $this->makeClass($teacher, 'My Class');
        $otherClass = $this->makeClass($otherTeacher, 'Other Class');

        $myStudent = User::factory()->student()->create(['name' => 'My Student']);
        $otherStudent = User::factory()->student()->create(['name' => 'Other Student']);
        $this->addMember($myClass, $myStudent);
        $this->addMember($otherClass, $otherStudent);

        $myModule = $this->makeModule($teacher, 'My Module', 'my-module');
        $otherModule = $this->makeModule($otherTeacher, 'Other Module', 'other-module');

        $this->attempt($myStudent, $myModule, 91);
        $this->attempt($otherStudent, $otherModule, 55);

        Feedback::create([
            'author_id' => $myStudent->id,
            'module_id' => $myModule->id,
            'subject' => 'My open feedback',
            'body' => 'Question about my module',
            'status' => 'open',
        ]);
        Feedback::create([
            'author_id' => $otherStudent->id,
            'module_id' => $otherModule->id,
            'subject' => 'Other open feedback',
            'body' => 'Question about other module',
            'status' => 'open',
        ]);

        Livewire::actingAs($teacher)
            ->test(Dashboard::class)
            ->assertViewHas('stats', fn (array $stats) => $this->statsByLabel($stats) === [
                'Classes' => 1,
                'Students' => 1,
                'Modules' => 1,
                'Open feedback' => 1,
            ])
            ->assertSee('My Student')
            ->assertSee('My Module')
            ->assertDontSee('Other Student')
            ->assertDontSee('Other Module')
            ->assertDontSee('Other open feedback');
    }

    public function test_admin_dashboard_shows_platform_wide_stats_and_pending_teachers(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        User::factory()->teacher(verified: false)->create();
        $student = User::factory()->student()->create(['name' => 'Platform Student']);

        $class = $this->makeClass($teacher, 'Platform Class');
        $this->addMember($class, $student);
        $module = $this->makeModule($teacher, 'Platform Module', 'platform-module');
        $this->attempt($student, $module, 88);

        Feedback::create([
            'author_id' => $student->id,
            'module_id' => $module->id,
            'body' => 'Open platform feedback',
            'status' => 'open',
        ]);

        Livewire::actingAs($admin)
            ->test(Dashboard::class)
            ->assertViewHas('stats', fn (array $stats) => $this->statsByLabel($stats) === [
                'Classes' => 1,
                'Students' => 1,
                'Modules' => 1,
                'Open feedback' => 1,
            ])
            ->assertViewHas('pendingTeacherCount', 1)
            ->assertSee('1 teacher awaiting verification.')
            ->assertSee('Platform Student')
            ->assertSee('Platform Module');
    }

    public function test_admin_gets_admin_menu_and_teacher_gets_flat_menu(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('>Admin</p>', false)
            ->assertDontSee('>Inbox</p>', false)
            ->assertDontSee('>Teach</p>', false)
            ->assertSeeInOrder(['Dashboard', 'Teachers', 'Classes', 'Students', 'Assignments', 'Modules', 'Feedback', 'Messages', 'Notifications', 'Debug', 'Library'])
            ->assertSee(route('admin.teachers'), false)
            ->assertSee(route('teach.classes'), false)
            ->assertSee(route('teach.students'), false)
            ->assertSee(route('teach.debug'), false);

        $this->actingAs($teacher)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('>Teach</p>', false)
            ->assertDontSee('>Inbox</p>', false)
            ->assertDontSee('>Admin</p>', false)
            ->assertSee(route('teach.classes'), false)
            ->assertSee(route('messages.index'), false)
            ->assertSee(route('notifications.index'), false)
            ->assertDontSee(route('admin.teachers'), false)
            ->assertDontSee(route('teach.debug'), false)
            ->assertDontSee('Quick links');
    }

    public function test_unverified_teacher_sees_verification_notice_on_dashboard(): void
    {
        $unverified = User::factory()->teacher(verified: false)->create();

        $this->actingAs($unverified)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Your teacher account is not verified yet.');
    }

    public function test_student_dashboard_does_not_render_staff_dashboard(): void
    {
        $student = User::factory()->student()->create(['role' => Role::Student]);

        $this->actingAs($student)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Progress map')
            ->assertDontSee('Next up')
            ->assertDontSee('due for review')
            ->assertDontSee('Recent attempts')
            ->assertDontSee('Your progress map')
            ->assertSee(route('learn.feedback'), false)
            ->assertSee('Join class');
    }
}
