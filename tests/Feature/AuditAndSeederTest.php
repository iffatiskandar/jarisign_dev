<?php

namespace Tests\Feature;

use App\Enums\SignCategory;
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
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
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
            'title' => 'M', 'slug' => 'm', 'created_by' => $teacher->id,
        ]);

        $class->delete();
        $module->delete();

        $this->assertSoftDeleted('classes', ['id' => $class->id]);
        $this->assertSoftDeleted('modules', ['id' => $module->id]);
        $this->assertNull(ClassRoom::find($class->id));
        $this->assertNotNull(ClassRoom::withTrashed()->find($class->id));
    }

    public function test_learning_levels_are_removed_and_categories_are_fixed(): void
    {
        foreach (['signs', 'modules', 'classes', 'student_profiles'] as $table) {
            $this->assertFalse(Schema::hasColumn($table, 'level'));
        }

        $this->assertSame(['alphabet', 'number'], array_column(SignCategory::cases(), 'value'));

        $this->expectException(InvalidArgumentException::class);
        Sign::create([
            'code' => 'X',
            'name' => 'Invalid category',
            'category' => 'words',
        ]);
    }

    public function test_seeders_populate_model_covered_sign_library_and_starter_modules(): void
    {
        Module::create([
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

    public function test_letter_a_and_number_zero_are_the_default_starting_points(): void
    {
        $this->seed([SignSeeder::class, ModuleSeeder::class, ModelRegistrySeeder::class]);
        $student = User::factory()->student()->create();
        $letterA = Module::where('slug', 'l1-alphabet-a')->firstOrFail();
        $letterZ = Module::where('slug', 'l1-alphabet-z')->firstOrFail();
        $numberZero = Module::where('slug', 'l1-numbers-0')->firstOrFail();
        $numberOne = Module::where('slug', 'l1-numbers-1')->firstOrFail();

        $this->assertTrue($letterA->isUnlockedFor($student));
        $this->assertTrue($numberZero->isUnlockedFor($student));
        $this->assertFalse($letterZ->isUnlockedFor($student));
        $this->assertFalse($numberOne->isUnlockedFor($student));

        $this->actingAs($student)->get(route('learn.modules.play', $letterA))
            ->assertOk()
            ->assertSee('data-capture-prompt', false)
            ->assertDontSee('Module intro');
        $this->actingAs($student)->get(route('learn.modules.play', $letterZ))->assertForbidden();
    }

    public function test_mastering_or_skipping_a_module_unlocks_only_the_next_one(): void
    {
        $this->seed([SignSeeder::class, ModuleSeeder::class, ModelRegistrySeeder::class]);
        $student = User::factory()->student()->create();
        $letterA = Module::where('slug', 'l1-alphabet-a')->firstOrFail();
        $letterB = Module::where('slug', 'l1-alphabet-b')->firstOrFail();
        $letterC = Module::where('slug', 'l1-alphabet-c')->firstOrFail();

        Attempt::create([
            'user_id' => $student->id,
            'module_id' => $letterA->id,
            'score' => 90,
            'passed' => true,
            'status' => 'completed',
            'model_version' => 'static-mlp-int8-v1',
            'completed_at' => now(),
        ]);
        $this->assertTrue($letterB->isUnlockedFor($student));
        $this->assertFalse($letterC->isUnlockedFor($student));

        $failed = Attempt::create([
            'user_id' => $student->id,
            'module_id' => $letterB->id,
            'score' => 0,
            'passed' => false,
            'status' => 'completed',
            'model_version' => 'static-mlp-int8-v1',
            'completed_at' => now(),
        ]);
        $failed->frames()->create([
            'frame_index' => 0,
            'prediction' => ['label' => 'C', 'correct' => false],
            'confidence' => 0.9,
            'model_version' => 'static-mlp-int8-v1',
            'created_at' => now(),
        ]);
        $this->assertFalse($letterC->isUnlockedFor($student));

        $skipped = Attempt::create([
            'user_id' => $student->id,
            'module_id' => $letterB->id,
            'score' => 0,
            'passed' => false,
            'status' => 'completed',
            'model_version' => 'static-mlp-int8-v1',
            'completed_at' => now(),
        ]);
        $skipped->frames()->create([
            'frame_index' => 0,
            'prediction' => ['label' => '-', 'correct' => false],
            'confidence' => null,
            'model_version' => 'static-mlp-int8-v1',
            'created_at' => now(),
        ]);
        $this->assertTrue($letterC->isUnlockedFor($student));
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
