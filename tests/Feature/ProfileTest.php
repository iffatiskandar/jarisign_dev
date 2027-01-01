<?php

namespace Tests\Feature;

use App\Livewire\Admin\Teachers;
use App\Livewire\Profile\Edit as ProfileEdit;
use App\Livewire\Teach\StudentIndex;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_edits_own_profile(): void
    {
        $teacher = User::factory()->teacher()->create(['name' => 'Old Name']);

        Livewire::actingAs($teacher)
            ->test(ProfileEdit::class)
            ->set('name', 'New Name')
            ->set('phone', '60123456789')
            ->set('school', 'SMK Test')
            ->call('save')
            ->assertHasNoErrors();

        $teacher->refresh();
        $this->assertSame('New Name', $teacher->name);
        $this->assertSame('60123456789', $teacher->phone);
        $this->assertSame('SMK Test', $teacher->teacherProfile->school);
    }

    public function test_admin_edits_student_and_teacher_profiles(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create(['name' => 'Student Old']);
        $teacher = User::factory()->teacher()->create(['name' => 'Teacher Old']);

        Livewire::actingAs($admin)
            ->test(StudentIndex::class)
            ->call('edit', $student->id)
            ->set('editName', 'Student New')
            ->set('editPhone', '60111')
            ->call('saveEdit')
            ->assertHasNoErrors();

        $this->assertSame('Student New', $student->fresh()->name);

        $profile = TeacherProfile::where('user_id', $teacher->id)->firstOrFail();

        Livewire::actingAs($admin)
            ->test(Teachers::class)
            ->call('edit', $profile->id)
            ->set('editName', 'Teacher New')
            ->set('editSchool', 'SMK Baru')
            ->call('saveEdit')
            ->assertHasNoErrors();

        $this->assertSame('Teacher New', $teacher->fresh()->name);
        $this->assertSame('SMK Baru', $profile->fresh()->school);
    }

    public function test_non_admin_cannot_edit_student_profile(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();

        Livewire::actingAs($teacher)
            ->test(StudentIndex::class)
            ->call('edit', $student->id)
            ->assertForbidden();
    }
}
