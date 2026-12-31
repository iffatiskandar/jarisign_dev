<?php

namespace Tests\Feature;

use App\Livewire\Admin\Teachers;
use App\Livewire\Learn\ModuleShow;
use App\Livewire\Student\Dashboard;
use App\Livewire\Student\StudentFeedback;
use App\Livewire\Teach\AnnouncementIndex;
use App\Livewire\Teach\AssignmentIndex;
use App\Livewire\Teach\ClassIndex;
use App\Livewire\Teach\ClassShow;
use App\Livewire\Teach\FeedbackIndex;
use App\Livewire\Teach\ModuleEdit;
use App\Livewire\Teach\ModuleIndex;
use App\Models\Announcement;
use App\Models\ClassRoom;
use App\Models\Feedback;
use App\Models\Invite;
use App\Models\ModelRegistry;
use App\Models\Module;
use App\Models\ModuleAssignment;
use App\Models\Sign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CrudTest extends TestCase
{
    use RefreshDatabase;

    private function makeSign(string $code = 'A'): Sign
    {
        return Sign::create([
            'code' => $code,
            'name' => "Letter {$code}",
            'gloss' => $code,
            'category' => 'alphabet',
            'model_class' => $code,
        ]);
    }

    private function makeModule(User $teacher, array $attributes = []): Module
    {
        return Module::create($attributes + [
            'title' => 'Alphabet',
            'slug' => 'alphabet',
            'level' => 'L1',
            'is_published' => true,
            'created_by' => $teacher->id,
        ]);
    }

    public function test_verified_teacher_can_create_edit_and_delete_a_class(): void
    {
        $teacher = User::factory()->teacher()->create();

        Livewire::actingAs($teacher)
            ->test(ClassIndex::class)
            ->set('name', 'Form 1 Bestari')
            ->set('level', 'L2')
            ->set('description', 'Monday evenings')
            ->call('save')
            ->assertHasNoErrors();

        $class = ClassRoom::where('name', 'Form 1 Bestari')->firstOrFail();
        $this->assertSame($teacher->id, $class->teacher_id);
        $this->assertSame('L2', $class->level);
        $this->assertSame(6, strlen($class->code));

        Livewire::actingAs($teacher)
            ->test(ClassIndex::class)
            ->call('edit', $class->id)
            ->assertSet('name', 'Form 1 Bestari')
            ->set('name', 'Form 1 Cemerlang')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Form 1 Cemerlang', $class->fresh()->name);

        Livewire::actingAs($teacher)
            ->test(ClassIndex::class)
            ->call('delete', $class->id);

        $this->assertSoftDeleted('classes', ['id' => $class->id]);
    }

    public function test_unverified_teacher_is_forbidden_from_creating_a_class(): void
    {
        $teacher = User::factory()->teacher(verified: false)->create();

        Livewire::actingAs($teacher)
            ->test(ClassIndex::class)
            ->set('name', 'Nope')
            ->call('save')
            ->assertForbidden();

        $this->assertDatabaseCount('classes', 0);
    }

    public function test_student_is_forbidden_from_teach_pages(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get(route('teach.classes'))->assertForbidden();
        $this->actingAs($student)->get(route('teach.modules'))->assertForbidden();
        $this->actingAs($student)->get(route('teach.assignments'))->assertForbidden();
        $this->actingAs($student)->get(route('teach.announcements'))->assertForbidden();
        $this->actingAs($student)->get(route('teach.feedback'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.teachers'))->assertForbidden();
    }

    public function test_teacher_manages_class_members_and_invites(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $class = ClassRoom::create([
            'teacher_id' => $teacher->id, 'name' => 'Kelas A', 'code' => ClassRoom::newCode(),
        ]);

        Livewire::actingAs($teacher)
            ->test(ClassShow::class, ['class' => $class])
            ->set('memberEmail', $student->email)
            ->call('addMember')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('class_members', ['class_id' => $class->id, 'student_id' => $student->id]);

        Livewire::actingAs($teacher)
            ->test(ClassShow::class, ['class' => $class])
            ->set('memberEmail', 'nobody@example.com')
            ->call('addMember')
            ->assertHasErrors('memberEmail');

        Livewire::actingAs($teacher)
            ->test(ClassShow::class, ['class' => $class])
            ->call('createInvite');

        $invite = Invite::where('class_id', $class->id)->firstOrFail();

        Livewire::actingAs($teacher)
            ->test(ClassShow::class, ['class' => $class])
            ->call('revokeInvite', $invite->id);
        $this->assertDatabaseMissing('invites', ['id' => $invite->id]);

        $memberId = $class->members()->firstOrFail()->id;
        Livewire::actingAs($teacher)
            ->test(ClassShow::class, ['class' => $class])
            ->call('removeMember', $memberId);
        $this->assertDatabaseMissing('class_members', ['id' => $memberId]);
    }

    public function test_teacher_cannot_open_another_teachers_class(): void
    {
        $owner = User::factory()->teacher()->create();
        $other = User::factory()->teacher()->create();
        $class = ClassRoom::create([
            'teacher_id' => $owner->id, 'name' => 'Kelas A', 'code' => ClassRoom::newCode(),
        ]);

        $this->actingAs($other)->get(route('teach.classes.show', $class))->assertForbidden();
    }

    public function test_teacher_creates_module_and_manages_sign_items(): void
    {
        $teacher = User::factory()->teacher()->create();
        $signA = $this->makeSign('A');
        $signB = $this->makeSign('B');

        Livewire::actingAs($teacher)
            ->test(ModuleIndex::class)
            ->set('title', 'Daily Words')
            ->set('level', 'L2')
            ->set('unlock_threshold', 85)
            ->set('is_published', true)
            ->call('save')
            ->assertHasNoErrors();

        $module = Module::where('title', 'Daily Words')->firstOrFail();
        $this->assertSame('daily-words', $module->slug);
        $this->assertSame($teacher->id, $module->created_by);
        $this->assertTrue($module->is_published);

        Livewire::actingAs($teacher)
            ->test(ModuleEdit::class, ['module' => $module])
            ->set('signId', (string) $signA->id)
            ->call('addSign')
            ->assertHasNoErrors()
            ->set('signId', (string) $signB->id)
            ->call('addSign')
            ->assertHasNoErrors()
            ->set('signId', (string) $signA->id)
            ->call('addSign')
            ->assertHasErrors('signId');

        $this->assertSame([$signA->id, $signB->id], $module->items()->orderBy('position')->pluck('sign_id')->all());

        $item = $module->items()->where('sign_id', $signA->id)->firstOrFail();

        Livewire::actingAs($teacher)
            ->test(ModuleEdit::class, ['module' => $module])
            ->set('title', 'Daily Words v2')
            ->set('unlock_threshold', 90)
            ->call('save')
            ->assertHasNoErrors()
            ->call('removeItem', $item->id);

        $module->refresh();
        $this->assertSame('Daily Words v2', $module->title);
        $this->assertSame(90, $module->unlock_threshold);
        $this->assertSame([$signB->id], $module->items()->pluck('sign_id')->all());

        Livewire::actingAs($teacher)
            ->test(ModuleIndex::class)
            ->call('delete', $module->id);
        $this->assertSoftDeleted('modules', ['id' => $module->id]);
    }

    public function test_teacher_assigns_module_to_own_class_and_student_sees_it(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $class = ClassRoom::create([
            'teacher_id' => $teacher->id, 'name' => 'Kelas A', 'code' => ClassRoom::newCode(),
        ]);
        $module = $this->makeModule($teacher);
        $class->members()->create(['student_id' => $student->id, 'status' => 'active', 'joined_at' => now()]);

        Livewire::actingAs($teacher)
            ->test(AssignmentIndex::class)
            ->set('moduleId', (string) $module->id)
            ->set('classId', (string) $class->id)
            ->set('dueAt', '2027-01-15')
            ->set('unlockThreshold', 75)
            ->set('requiredModelVersion', 'static-mlp-int8-v1')
            ->call('save')
            ->assertHasErrors('requiredModelVersion'); // registry empty in this test

        ModelRegistry::create([
            'key' => 'static-mlp-int8-v1', 'version' => 'v1', 'task' => 'static', 'model' => 'mlp',
            'quant' => 'int8', 'path' => 'v1/mlp/model_int8.onnx', 'sha256' => str_repeat('a', 64),
        ]);

        Livewire::actingAs($teacher)
            ->test(AssignmentIndex::class)
            ->set('moduleId', (string) $module->id)
            ->set('classId', (string) $class->id)
            ->set('dueAt', '2027-01-15')
            ->set('unlockThreshold', 75)
            ->set('requiredModelVersion', 'static-mlp-int8-v1')
            ->call('save')
            ->assertHasNoErrors();

        $assignment = ModuleAssignment::firstOrFail();
        $this->assertSame($teacher->id, $assignment->assigned_by);
        $this->assertSame(75, $assignment->unlock_threshold);
        $this->assertSame('static-mlp-int8-v1', $assignment->required_model_version);

        Livewire::actingAs($student)
            ->test(Dashboard::class)
            ->assertSee('Alphabet')
            ->assertSee('Kelas A');

        Livewire::actingAs($teacher)
            ->test(AssignmentIndex::class)
            ->call('delete', $assignment->id);
        $this->assertSoftDeleted('module_assignments', ['id' => $assignment->id]);
    }

    public function test_teacher_cannot_assign_to_someone_elses_class(): void
    {
        $teacher = User::factory()->teacher()->create();
        $other = User::factory()->teacher()->create();
        $class = ClassRoom::create([
            'teacher_id' => $other->id, 'name' => 'Not mine', 'code' => ClassRoom::newCode(),
        ]);
        $module = $this->makeModule($teacher);

        Livewire::actingAs($teacher)
            ->test(AssignmentIndex::class)
            ->set('moduleId', (string) $module->id)
            ->set('classId', (string) $class->id)
            ->call('save')
            ->assertForbidden();

        $this->assertDatabaseCount('module_assignments', 0);
    }

    public function test_teacher_creates_edits_and_deletes_announcements(): void
    {
        $teacher = User::factory()->teacher()->create();
        $class = ClassRoom::create([
            'teacher_id' => $teacher->id, 'name' => 'Kelas A', 'code' => ClassRoom::newCode(),
        ]);

        Livewire::actingAs($teacher)
            ->test(AnnouncementIndex::class)
            ->set('classId', (string) $class->id)
            ->set('title', 'No class Monday')
            ->set('body', 'Public holiday.')
            ->set('publish', true)
            ->call('save')
            ->assertHasNoErrors();

        $announcement = Announcement::firstOrFail();
        $this->assertNotNull($announcement->published_at);

        Livewire::actingAs($teacher)
            ->test(AnnouncementIndex::class)
            ->call('edit', $announcement->id)
            ->set('title', 'No class Tuesday')
            ->set('publish', false)
            ->call('save')
            ->assertHasNoErrors();

        $announcement->refresh();
        $this->assertSame('No class Tuesday', $announcement->title);
        $this->assertNull($announcement->published_at);

        Livewire::actingAs($teacher)
            ->test(AnnouncementIndex::class)
            ->call('delete', $announcement->id);
        $this->assertSoftDeleted('announcements', ['id' => $announcement->id]);
    }

    public function test_student_feedback_flows_to_module_owner_and_gets_resolved(): void
    {
        $teacher = User::factory()->teacher()->create();
        $other = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $module = $this->makeModule($teacher);

        Livewire::actingAs($student)
            ->test(StudentFeedback::class)
            ->set('moduleId', (string) $module->id)
            ->set('subject', 'Audio')
            ->set('body', 'Too quiet')
            ->call('submitFeedback')
            ->assertHasNoErrors();

        $feedback = Feedback::firstOrFail();
        $this->assertSame($student->id, $feedback->author_id);
        $this->assertSame('open', $feedback->status);

        Livewire::actingAs($other)
            ->test(FeedbackIndex::class)
            ->assertDontSee('Too quiet');

        Livewire::actingAs($teacher)
            ->test(FeedbackIndex::class)
            ->assertSee('Too quiet')
            ->call('resolve', $feedback->id);

        $this->assertSame('resolved', $feedback->fresh()->status);

        Livewire::actingAs($student)
            ->test(StudentFeedback::class)
            ->call('deleteFeedback', $feedback->id);
        $this->assertSoftDeleted('feedback', ['id' => $feedback->id]);
    }

    public function test_admin_verifies_and_unverifies_a_teacher(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher(verified: false)->create();
        $profile = $teacher->teacherProfile;

        $this->actingAs($teacher)->get(route('admin.teachers'))->assertForbidden();

        Livewire::actingAs($admin)
            ->test(Teachers::class)
            ->call('verify', $profile->id);

        $profile->refresh();
        $this->assertNotNull($profile->verified_at);
        $this->assertSame($admin->id, $profile->verified_by);
        $this->assertTrue($teacher->fresh()->isVerifiedTeacher());

        Livewire::actingAs($admin)
            ->test(Teachers::class)
            ->call('unverify', $profile->id);

        $this->assertNull($profile->fresh()->verified_at);
    }

    public function test_student_views_published_module_but_not_draft(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $this->makeSign('A');
        $published = $this->makeModule($teacher, ['slug' => 'pub', 'title' => 'Published']);
        $published->items()->create(['sign_id' => Sign::firstOrFail()->id, 'position' => 1]);
        $draft = $this->makeModule($teacher, ['slug' => 'draft', 'title' => 'Draft', 'is_published' => false]);

        $this->actingAs($student)->get(route('learn.modules.show', $published))
            ->assertOk()->assertSeeText('Published')->assertSeeText('Letter A');

        $this->actingAs($student)->get(route('learn.modules.show', $draft))->assertForbidden();

        Livewire::actingAs($student)
            ->test(ModuleShow::class, ['module' => $published])
            ->assertSee('Letter A');
    }
}
