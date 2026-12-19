<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Announcement;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\Feedback;
use App\Models\Module;
use App\Models\ModuleAssignment;
use App\Models\Sign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PolicyTest extends TestCase
{
    use RefreshDatabase;

    private function unverifiedTeacher(): User
    {
        $user = User::factory()->create(['role' => Role::Teacher]);
        $user->teacherProfile()->create();

        return $user;
    }

    private function classOwnedBy(User $teacher): ClassRoom
    {
        return ClassRoom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Class 5 Amanah',
            'code' => ClassRoom::newCode(),
        ]);
    }

    public function test_unverified_teacher_cannot_create_classes_or_modules_but_can_browse(): void
    {
        $teacher = $this->unverifiedTeacher();

        $this->assertFalse(Gate::forUser($teacher)->allows('create', ClassRoom::class));
        $this->assertFalse(Gate::forUser($teacher)->allows('create', Module::class));
        $this->assertTrue(Gate::forUser($teacher)->allows('viewAny', ClassRoom::class));
    }

    public function test_verified_teacher_and_admin_can_create_classes(): void
    {
        $verified = User::factory()->teacher(verified: true)->create();
        $admin = User::factory()->admin()->create();

        $this->assertTrue(Gate::forUser($verified)->allows('create', ClassRoom::class));
        $this->assertTrue(Gate::forUser($admin)->allows('create', ClassRoom::class));
    }

    public function test_student_cannot_manage_classes_and_only_views_joined_classes(): void
    {
        $teacher = User::factory()->teacher()->create();
        $class = $this->classOwnedBy($teacher);
        $student = User::factory()->student()->create();
        $other = User::factory()->student()->create();

        $this->assertFalse(Gate::forUser($student)->allows('create', ClassRoom::class));
        $this->assertFalse(Gate::forUser($student)->allows('view', $class));

        ClassMember::create([
            'class_id' => $class->id,
            'student_id' => $student->id,
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $this->assertTrue(Gate::forUser($student)->allows('view', $class));
        $this->assertFalse(Gate::forUser($student)->allows('update', $class));
        $this->assertFalse(Gate::forUser($student)->allows('delete', $class));
        $this->assertFalse(Gate::forUser($other)->allows('view', $class));
    }

    public function test_teacher_cannot_update_another_teachers_class_but_admin_can(): void
    {
        $owner = User::factory()->teacher()->create();
        $other = User::factory()->teacher()->create();
        $admin = User::factory()->admin()->create();
        $class = $this->classOwnedBy($owner);

        $this->assertTrue(Gate::forUser($owner)->allows('update', $class));
        $this->assertFalse(Gate::forUser($other)->allows('update', $class));
        $this->assertFalse(Gate::forUser($other)->allows('delete', $class));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $class));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $class));
    }

    public function test_unverified_teacher_cannot_update_class_even_if_listed_as_owner(): void
    {
        $unverified = $this->unverifiedTeacher();
        $class = $this->classOwnedBy($unverified);

        $this->assertFalse(Gate::forUser($unverified)->allows('update', $class));
    }

    public function test_module_visibility_and_ownership(): void
    {
        $owner = User::factory()->teacher()->create();
        $other = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();

        $published = Module::create([
            'title' => 'Published', 'slug' => 'published', 'level' => 'L1',
            'is_published' => true, 'created_by' => $owner->id,
        ]);
        $draft = Module::create([
            'title' => 'Draft', 'slug' => 'draft', 'level' => 'L2',
            'is_published' => false, 'created_by' => $owner->id,
        ]);

        $this->assertTrue(Gate::forUser($student)->allows('view', $published));
        $this->assertFalse(Gate::forUser($student)->allows('view', $draft));
        $this->assertFalse(Gate::forUser($student)->allows('create', Module::class));
        $this->assertFalse(Gate::forUser($student)->allows('update', $published));

        $this->assertTrue(Gate::forUser($owner)->allows('update', $draft));
        $this->assertFalse(Gate::forUser($other)->allows('update', $draft));
        $this->assertFalse(Gate::forUser($other)->allows('delete', $draft));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $draft));
    }

    public function test_assignments_are_scoped_to_teacher_and_assigned_student(): void
    {
        $teacher = User::factory()->teacher()->create();
        $other = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $class = $this->classOwnedBy($teacher);
        $module = Module::create([
            'title' => 'Basics', 'slug' => 'basics', 'level' => 'L1',
            'is_published' => true, 'created_by' => $teacher->id,
        ]);
        ClassMember::create(['class_id' => $class->id, 'student_id' => $student->id, 'status' => 'active']);

        $assignment = ModuleAssignment::create([
            'module_id' => $module->id,
            'class_id' => $class->id,
            'assigned_by' => $teacher->id,
        ]);

        $this->assertTrue(Gate::forUser($teacher)->allows('update', $assignment));
        $this->assertTrue(Gate::forUser($student)->allows('view', $assignment));
        $this->assertFalse(Gate::forUser($student)->allows('create', ModuleAssignment::class));
        $this->assertFalse(Gate::forUser($student)->allows('update', $assignment));
        $this->assertFalse(Gate::forUser($other)->allows('update', $assignment));
        $this->assertFalse(Gate::forUser($other)->allows('view', $assignment));

        $direct = ModuleAssignment::create([
            'module_id' => $module->id,
            'student_id' => $student->id,
            'assigned_by' => $teacher->id,
        ]);
        $this->assertTrue(Gate::forUser($student)->allows('view', $direct));
        $this->assertFalse(Gate::forUser($other)->allows('view', $direct));
    }

    public function test_announcements_and_feedback_policies(): void
    {
        $teacher = User::factory()->teacher()->create();
        $other = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $outsider = User::factory()->student()->create();
        $class = $this->classOwnedBy($teacher);
        ClassMember::create(['class_id' => $class->id, 'student_id' => $student->id, 'status' => 'active']);

        $announcement = Announcement::create([
            'class_id' => $class->id, 'author_id' => $teacher->id,
            'title' => 'Hi', 'body' => 'Class starts Monday', 'published_at' => now(),
        ]);

        $this->assertTrue(Gate::forUser($student)->allows('view', $announcement));
        $this->assertFalse(Gate::forUser($outsider)->allows('view', $announcement));
        $this->assertTrue(Gate::forUser($teacher)->allows('update', $announcement));
        $this->assertFalse(Gate::forUser($other)->allows('update', $announcement));
        $this->assertFalse(Gate::forUser($student)->allows('create', Announcement::class));

        $module = Module::create([
            'title' => 'Basics', 'slug' => 'basics', 'level' => 'L1',
            'is_published' => true, 'created_by' => $teacher->id,
        ]);
        $feedback = Feedback::create([
            'author_id' => $student->id, 'module_id' => $module->id,
            'subject' => 'Video', 'body' => 'Audio too quiet',
        ]);

        $this->assertTrue(Gate::forUser($student)->allows('create', Feedback::class));
        $this->assertTrue(Gate::forUser($student)->allows('view', $feedback));
        $this->assertFalse(Gate::forUser($outsider)->allows('view', $feedback));
        $this->assertTrue(Gate::forUser($teacher)->allows('view', $feedback));
        $this->assertFalse(Gate::forUser($other)->allows('view', $feedback));
        $this->assertTrue(Gate::forUser($teacher)->allows('update', $feedback));
        $this->assertFalse(Gate::forUser($other)->allows('update', $feedback));
        $this->assertTrue(Gate::forUser($student)->allows('delete', $feedback));
        $this->assertFalse(Gate::forUser($teacher)->allows('delete', $feedback));
    }

    public function test_sign_library_is_readable_by_all_but_writable_only_by_admin(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();
        $sign = Sign::create(['code' => 'A', 'name' => 'Letter A', 'category' => 'alphabet']);

        $this->assertTrue(Gate::forUser($student)->allows('view', $sign));
        $this->assertFalse(Gate::forUser($teacher)->allows('create', Sign::class));
        $this->assertFalse(Gate::forUser($teacher)->allows('update', $sign));
        $this->assertTrue(Gate::forUser($admin)->allows('create', Sign::class));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $sign));
    }

    public function test_manage_users_gate_is_admin_only(): void
    {
        $this->assertTrue(Gate::forUser(User::factory()->admin()->create())->allows('manage-users'));
        $this->assertFalse(Gate::forUser(User::factory()->teacher()->create())->allows('manage-users'));
        $this->assertFalse(Gate::forUser(User::factory()->student()->create())->allows('manage-users'));
    }
}
