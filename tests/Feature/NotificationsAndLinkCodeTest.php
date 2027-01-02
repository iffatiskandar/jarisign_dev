<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Messages\Index as MessagesIndex;
use App\Livewire\Notifications\Index as NotificationsIndex;
use App\Livewire\Teach\AssignmentIndex;
use App\Livewire\Teach\ClassShow;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\Feedback;
use App\Models\GuardianLinkCode;
use App\Models\Module;
use App\Models\User;
use App\Notifications\AssignmentAssigned;
use App\Notifications\FeedbackReplied;
use App\Notifications\MessageReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationsAndLinkCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_generate_a_parent_link_code_from_the_class_page(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create(['name' => 'Aisyah']);
        $class = ClassRoom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Form 1 Bestari',
            'code' => ClassRoom::newCode(),
        ]);
        $member = ClassMember::create([
            'class_id' => $class->id,
            'student_id' => $student->id,
            'status' => 'active',
            'joined_at' => now(),
        ]);

        Livewire::actingAs($teacher)
            ->test(ClassShow::class, ['class' => $class])
            ->call('generateLinkCode', $member->id)
            ->assertHasNoErrors()
            ->assertSee('Parent code:');

        $code = GuardianLinkCode::where('student_id', $student->id)->firstOrFail();
        $this->assertSame($teacher->id, $code->created_by);
        $this->assertSame(8, strlen($code->code));
        $this->assertTrue($code->isValid());
        $this->assertTrue($code->expires_at->between(now()->addDays(6), now()->addDays(8)));

        Livewire::actingAs($teacher)
            ->test(ClassShow::class, ['class' => $class])
            ->assertSee($code->code);

        $otherTeacher = User::factory()->teacher()->create();
        $this->actingAs($otherTeacher)->get(route('teach.classes.show', $class))->assertForbidden();
        $this->assertSame(1, GuardianLinkCode::count());

        $unverified = User::factory()->teacher(verified: false)->create();
        $class->update(['teacher_id' => $unverified->id]);
        Livewire::actingAs($unverified)
            ->test(ClassShow::class, ['class' => $class])
            ->call('generateLinkCode', $member->id)
            ->assertForbidden();
        $this->assertSame(1, GuardianLinkCode::count());
    }

    public function test_notifications_page_lists_marks_read_and_scopes_to_the_authenticated_user(): void
    {
        $parent = User::factory()->create([
            'name' => 'Pn Salma',
            'email' => 'tg_5001@telegram.local',
            'role' => Role::Parent,
        ]);
        $feedback = Feedback::create([
            'author_id' => $parent->id,
            'subject' => 'Telegram: Aisyah',
            'body' => 'Please help.',
            'status' => 'open',
        ]);

        $this->get(route('notifications.index'))->assertRedirect('/login');

        $feedback->update(['reply' => 'test reply']);
        $parent->notify(new FeedbackReplied($feedback));
        $first = $parent->notifications()->firstOrFail();
        $this->assertStringNotContainsString('Notifications (1)', $this->actingAs($parent)->get(route('dashboard'))->assertOk()->getContent());

        $this->actingAs($parent)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Teacher replied about Telegram: Aisyah')
            ->assertSee('test reply')
            ->assertSee('Mark all read');

        $other = User::factory()->student()->create();
        Livewire::actingAs($other)
            ->test(NotificationsIndex::class)
            ->call('markRead', $first->id);
        $this->assertNull($first->fresh()->read_at);

        Livewire::actingAs($parent)
            ->test(NotificationsIndex::class)
            ->call('markRead', $first->id);
        $this->assertNotNull($first->fresh()->read_at);

        $feedback->update(['reply' => 'Second reply']);
        $parent->notify(new FeedbackReplied($feedback));
        $second = $parent->notifications()->whereKeyNot($first->id)->firstOrFail();
        $this->assertNull($second->read_at);

        Livewire::actingAs($parent)
            ->test(NotificationsIndex::class)
            ->call('markAllRead')
            ->assertHasNoErrors()
            ->assertSee('All notifications marked read.');
        $this->assertSame(0, $parent->unreadNotifications()->count());
        $this->assertNotNull($second->fresh()->read_at);
    }

    public function test_assignment_and_message_events_create_notifications(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $class = ClassRoom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Form 1 Bestari',
            'code' => ClassRoom::newCode(),
        ]);
        $class->members()->create(['student_id' => $student->id, 'status' => 'active', 'joined_at' => now()]);
        $module = Module::create([
            'title' => 'Alphabet',
            'slug' => 'alphabet',
            'is_published' => true,
            'created_by' => $teacher->id,
        ]);

        Livewire::actingAs($teacher)
            ->test(AssignmentIndex::class)
            ->set('moduleId', (string) $module->id)
            ->set('classId', (string) $class->id)
            ->set('dueAt', '2027-01-15')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame(1, $student->notifications()->where('type', AssignmentAssigned::class)->count());

        Livewire::actingAs($teacher)
            ->test(MessagesIndex::class)
            ->set('newClassId', (string) $class->id)
            ->set('newSubject', 'Homework help')
            ->set('newBody', 'Ask me anything about the assignment.')
            ->call('createThread')
            ->assertHasNoErrors();
        $this->assertSame(1, $student->notifications()->where('type', MessageReceived::class)->count());

        Livewire::actingAs($student)
            ->test(NotificationsIndex::class)
            ->assertSee('New assignment: Alphabet')
            ->assertSee('posted in Homework help')
            ->assertSee('Open');
        $this->assertSame(2, $student->notifications()->count());
    }

    public function test_student_sidebar_orders_links_and_shows_unread_notification_count(): void
    {
        $student = User::factory()->student()->create();
        $feedback = Feedback::create([
            'author_id' => $student->id,
            'subject' => 'Assignment help',
            'body' => 'Please help.',
            'status' => 'open',
            'reply' => 'Done',
        ]);

        $this->actingAs($student)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('nav-heading">Learn', false)
            ->assertDontSee('aria-label="1 unread"', false)
            ->assertSeeInOrder(['Dashboard', 'Metrics', 'Feedback', 'Messages', 'Notifications', 'Library']);

        $student->notify(new FeedbackReplied($feedback));

        $this->actingAs($student)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('aria-label="1 unread"', false);
    }

    public function test_teacher_sidebar_has_single_section_in_order_without_headings(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('nav-heading">Teach', false)
            ->assertDontSee('nav-heading">Inbox', false)
            ->assertSeeInOrder(['Dashboard', 'Classes', 'Students', 'Assignments', 'Modules', 'Feedback', 'Messages', 'Notifications', 'Library']);
    }
}
