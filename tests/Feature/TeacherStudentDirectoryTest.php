<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Teach\StudentIndex;
use App\Models\Attempt;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TeacherStudentDirectoryTest extends TestCase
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

    public function test_teacher_sees_all_students_including_other_classes(): void
    {
        $teacher = User::factory()->teacher()->create();
        $otherTeacher = User::factory()->teacher()->create();
        $ownStudent = User::factory()->student()->create(['name' => 'Own Class Student']);
        $otherStudent = User::factory()->student()->create(['name' => 'Other Class Student']);

        ClassMember::create([
            'class_id' => $this->makeClass($teacher, 'Mine')->id,
            'student_id' => $ownStudent->id,
            'status' => 'active',
            'joined_at' => now(),
        ]);
        ClassMember::create([
            'class_id' => $this->makeClass($otherTeacher, 'Other')->id,
            'student_id' => $otherStudent->id,
            'status' => 'active',
            'joined_at' => now(),
        ]);

        Livewire::actingAs($teacher)
            ->test(StudentIndex::class)
            ->assertSee('Own Class Student')
            ->assertSee('Other Class Student')
            ->assertSee(route('teach.students.metrics', $ownStudent), false)
            ->assertDontSee(route('teach.students.metrics', $otherStudent), false)
            ->assertSee('Mine')
            ->assertSee('Other');
    }

    public function test_teacher_can_search_students_by_name_and_email(): void
    {
        $teacher = User::factory()->teacher()->create();
        User::factory()->student()->create([
            'name' => 'Aisyah binti Rahman',
            'email' => 'aisyah@example.test',
        ]);
        User::factory()->student()->create([
            'name' => 'Tan Jia Hui',
            'email' => 'jiahui@example.test',
        ]);

        Livewire::actingAs($teacher)
            ->test(StudentIndex::class)
            ->set('search', 'Aisyah')
            ->assertSee('Aisyah binti Rahman')
            ->assertDontSee('Tan Jia Hui')
            ->set('search', 'jiahui@example.test')
            ->assertSee('Tan Jia Hui')
            ->assertDontSee('Aisyah binti Rahman')
            ->set('search', 'nobody-matches')
            ->assertSee('No students match this search.');
    }

    public function test_directory_shows_attempt_stats(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create(['name' => 'Stats Student']);
        $module = Module::create([
            'title' => 'Alphabet',
            'slug' => 'alphabet',
            'position' => 1,
            'is_published' => true,
            'created_by' => $teacher->id,
        ]);

        foreach ([85, 95] as $index => $score) {
            Attempt::create([
                'user_id' => $student->id,
                'module_id' => $module->id,
                'score' => $score,
                'passed' => true,
                'status' => 'completed',
                'model_version' => 'static-mlp-int8-v1',
                'started_at' => now()->subMinutes(10 - $index),
                'completed_at' => now(),
            ]);
        }

        Livewire::actingAs($teacher)
            ->test(StudentIndex::class)
            ->assertSee('Stats Student')
            ->assertSee('90.0');
    }

    public function test_admin_can_view_directory_but_students_and_parents_cannot(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();
        $parent = User::factory()->create(['role' => Role::Parent]);

        Livewire::actingAs($admin)->test(StudentIndex::class)->assertStatus(200);

        Livewire::actingAs($student)->test(StudentIndex::class)->assertStatus(403);
        Livewire::actingAs($parent)->test(StudentIndex::class)->assertStatus(403);

        $this->actingAs($student)->get(route('teach.students'))->assertForbidden();
        $this->actingAs($admin)->get(route('teach.students'))->assertOk();
    }
}
