<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_dashboard_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_auth_views_render(): void
    {
        $this->get('/login')->assertOk()->assertSeeText('Log in');
        $this->get('/register')->assertOk()->assertSeeText('Create account');
        $this->get('/forgot-password')->assertOk()->assertSeeText('Forgot password');
    }

    public function test_student_registration_creates_student_profile_and_logs_in(): void
    {
        $response = $this->post('/register', [
            'name' => 'Aisyah',
            'email' => 'aisyah@example.com',
            'role' => 'student',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::where('email', 'aisyah@example.com')->firstOrFail();
        $this->assertSame(Role::Student, $user->role);
        $this->assertNotNull($user->studentProfile);
        $this->assertNull($user->teacherProfile);
    }

    public function test_teacher_registration_creates_unverified_teacher_profile(): void
    {
        $this->post('/register', [
            'name' => 'Cikgu Farid',
            'email' => 'farid@example.com',
            'role' => 'teacher',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect('/teach/classes');

        $user = User::where('email', 'farid@example.com')->firstOrFail();
        $this->assertSame(Role::Teacher, $user->role);
        $this->assertNotNull($user->teacherProfile);
        $this->assertNull($user->teacherProfile->verified_at);
        $this->assertFalse($user->isVerifiedTeacher());
    }

    public function test_teacher_login_redirects_to_classes(): void
    {
        $teacher = User::factory()->teacher()->create(['password' => 'Password123!']);

        $this->post('/login', [
            'email' => $teacher->email,
            'password' => 'Password123!',
        ])->assertRedirect('/teach/classes');

        $this->assertAuthenticatedAs($teacher);
    }

    public function test_admin_login_redirects_to_admin_teachers(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'Password123!']);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'Password123!',
        ])->assertRedirect('/admin/teachers');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_student_login_redirects_to_dashboard(): void
    {
        $student = User::factory()->student()->create(['password' => 'Password123!']);

        $this->post('/login', [
            'email' => $student->email,
            'password' => 'Password123!',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($student);
    }

    public function test_admin_role_cannot_be_self_registered(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'Mallory',
            'email' => 'mallory@example.com',
            'role' => 'admin',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect('/register')->assertSessionHasErrors('role');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'mallory@example.com']);
    }

    public function test_registered_user_can_log_out(): void
    {
        $user = User::factory()->student()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }
}
