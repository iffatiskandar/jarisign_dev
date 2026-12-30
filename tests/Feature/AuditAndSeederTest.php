<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Attempt;
use App\Models\AuditLog;
use App\Models\ClassRoom;
use App\Models\ModelRegistry;
use App\Models\Module;
use App\Models\ModuleAssignment;
use App\Models\Sign;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\ModelRegistrySeeder;
use Database\Seeders\ModuleSeeder;
use Database\Seeders\SignSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_model_changes_write_audit_logs_and_audit_logs_are_append_only(): void
    {
        $teacher = User::factory()->teacher()->create();
        $this->actingAs($teacher);

        $class = ClassRoom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Kelas A',
            'code' => ClassRoom::newCode(),
        ]);

        $created = AuditLog::where('auditable_type', ClassRoom::class)
            ->where('auditable_id', $class->id)
            ->where('action', 'created')
            ->firstOrFail();
        $this->assertSame($teacher->id, $created->user_id);
        $this->assertSame('Kelas A', $created->new['name']);

        $class->update(['name' => 'Kelas B']);

        $updated = AuditLog::where('action', 'updated')->latest('id')->firstOrFail();
        $this->assertSame('Kelas A', $updated->old['name']);
        $this->assertSame('Kelas B', $updated->new['name']);

        $class->delete();

        $deleted = AuditLog::where('action', 'deleted')->latest('id')->firstOrFail();
        $this->assertSame('Kelas B', $deleted->old['name']);
        $this->assertNull($deleted->new);

        $this->expectException(LogicException::class);
        $created->update(['action' => 'tampered']);
    }

    public function test_user_password_is_never_written_to_audit_logs(): void
    {
        $user = User::factory()->admin()->create();

        $log = AuditLog::where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->where('action', 'created')
            ->firstOrFail();

        $this->assertArrayNotHasKey('password', $log->new);
        $this->assertArrayNotHasKey('remember_token', $log->new);
    }

    public function test_user_content_uses_soft_deletes(): void
    {
        $teacher = User::factory()->teacher()->create();
        $class = ClassRoom::create([
            'teacher_id' => $teacher->id, 'name' => 'Kelas A', 'code' => ClassRoom::newCode(),
        ]);
        $module = Module::create([
            'title' => 'M', 'slug' => 'm', 'level' => 'L1', 'created_by' => $teacher->id,
        ]);
        $announcement = Announcement::create([
            'class_id' => $class->id, 'author_id' => $teacher->id, 'title' => 'T', 'body' => 'B',
        ]);

        $class->delete();
        $module->delete();
        $announcement->delete();

        $this->assertSoftDeleted('classes', ['id' => $class->id]);
        $this->assertSoftDeleted('modules', ['id' => $module->id]);
        $this->assertSoftDeleted('announcements', ['id' => $announcement->id]);
        $this->assertNull(ClassRoom::find($class->id));
        $this->assertNotNull(ClassRoom::withTrashed()->find($class->id));
    }

    public function test_seeders_populate_model_covered_sign_library_and_l1_modules(): void
    {
        Module::create([
            'level' => 'L1',
            'title' => 'Fingerspelling A–Z',
            'slug' => 'l1-fingerspelling-az',
            'position' => 0,
            'unlock_threshold' => 80,
            'is_published' => true,
        ]);

        $this->seed([SignSeeder::class, ModuleSeeder::class, ModelRegistrySeeder::class]);

        $this->assertSame(37, Sign::count());
        $this->assertSame(26, Sign::where('category', 'alphabet')->count());
        $this->assertSame(11, Sign::where('category', 'number')->count());
        $this->assertDatabaseHas('signs', ['code' => 'J', 'model_class' => 'J']);
        $this->assertDatabaseHas('signs', ['code' => '10', 'model_class' => '10']);

        $this->assertSame(37, Module::count());
        $this->assertSame(26, Module::where('slug', 'like', 'l1-alphabet-%')->count());
        $this->assertSame(11, Module::where('slug', 'like', 'l1-numbers-%')->count());
        $this->assertSame(37, Module::with('items')->get()->sum(fn (Module $module) => $module->items->count()));
        $this->assertSame(1, Module::with('items')->get()->max(fn (Module $module) => $module->items->count()));

        $first = Module::where('slug', 'l1-alphabet-a')->firstOrFail();
        $this->assertSame('L1', $first->level);
        $this->assertTrue($first->is_published);
        $this->assertSame('Letter A', $first->title);
        $this->assertSame(['A'], $first->items()->with('sign')->get()->pluck('sign.code')->all());
        $this->assertDatabaseHas('modules', ['slug' => 'l1-numbers-10', 'title' => 'Number 10', 'deleted_at' => null]);
        $this->assertSoftDeleted('modules', ['slug' => 'l1-fingerspelling-az']);

        $this->assertSame(4, ModelRegistry::count());
        $default = ModelRegistry::where('is_default', true)->get();
        $this->assertCount(1, $default);
        $this->assertSame('static-mlp-int8-v1', $default->first()->key);

        $registry = json_decode(file_get_contents(storage_path('app/models/registry.json')), true, flags: JSON_THROW_ON_ERROR);
        $entry = collect($registry['entries'])->firstWhere('id', 'static-mlp-int8-v1');
        $this->assertSame($entry['sha256'], $default->first()->sha256);
        $this->assertSame($entry['file'], $default->first()->path);
    }

    public function test_seeders_are_idempotent(): void
    {
        $this->seed([SignSeeder::class, ModuleSeeder::class, ModelRegistrySeeder::class]);
        $this->seed([SignSeeder::class, ModuleSeeder::class, ModelRegistrySeeder::class]);

        $this->assertSame(37, Sign::count());
        $this->assertSame(37, Module::count());
        $this->assertSame(37, Module::with('items')->get()->sum(fn (Module $module) => $module->items->count()));
        $this->assertSame(4, ModelRegistry::count());
    }

    public function test_every_single_sign_letter_module_is_open_practice_for_students(): void
    {
        $this->seed([SignSeeder::class, ModuleSeeder::class, ModelRegistrySeeder::class]);
        $student = User::factory()->student()->create();
        $letterZ = Module::where('slug', 'l1-alphabet-z')->firstOrFail();

        $this->assertTrue($letterZ->isUnlockedFor($student));
        $this->actingAs($student)->get(route('learn.modules.play', $letterZ))
            ->assertOk()
            ->assertSee('data-capture-prompt', false)
            ->assertDontSee('Module intro');
    }

    public function test_demo_data_seeder_uses_single_sign_modules(): void
    {
        $this->seed([SignSeeder::class, ModuleSeeder::class, ModelRegistrySeeder::class]);
        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'demo.student.aisyah@example.test']);
        $this->assertSame(37, Module::count());
        $this->assertSame(74, ModuleAssignment::count());

        $student = User::where('email', 'demo.student.aisyah@example.test')->firstOrFail();
        $attempt = Attempt::with('frames')->where('user_id', $student->id)->firstOrFail();
        $this->assertContains($attempt->module_id, Module::pluck('id')->all());
        $this->assertSame(1, $attempt->frames->count());
        $this->assertTrue($attempt->frames->every(fn ($frame) => $frame->prediction['correct'] === true || $frame->confidence <= 0.7));
    }
}
