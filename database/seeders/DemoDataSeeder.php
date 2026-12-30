<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Announcement;
use App\Models\Assessment;
use App\Models\Attempt;
use App\Models\Checkin;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\Feedback;
use App\Models\GuardianLink;
use App\Models\GuardianProfile;
use App\Models\Invite;
use App\Models\Message;
use App\Models\Milestone;
use App\Models\ModelRegistry;
use App\Models\Module;
use App\Models\ModuleAssignment;
use App\Models\Sign;
use App\Models\SignAsset;
use App\Models\SrsCard;
use App\Models\TeacherProfile;
use App\Models\Thread;
use App\Models\User;
use App\Notifications\FeedbackReplied;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Idempotent realistic demo dataset (small volume) for the live/pilot database.
 * Run explicitly: php artisan db:seed --class=DemoDataSeeder --force
 * Never touches existing non-demo users, signs, modules, or the existing admin.
 */
class DemoDataSeeder extends Seeder
{
    public const PASSWORD = 'Password123!';

    private const CONFUSIONS = [
        'J' => 'I', 'Z' => 'S', 'G' => 'H', 'P' => 'J', 'O' => '0',
        '0' => 'O', '2' => 'Z', '5' => 'S', '7' => '1', '1' => '7',
        '4' => '9', '9' => '4', 'B' => 'D', 'D' => 'B', 'M' => 'N',
        'N' => 'M', 'U' => 'V', 'V' => 'U', 'K' => 'X', 'X' => 'K',
    ];

    /** @var array<int, array<int, array<string, mixed>>> */
    private array $srsState = [];

    public function run(): void
    {
        $admin = User::where('role', Role::Admin)->orderBy('id')->first();
        $modelKeys = ModelRegistry::pluck('key')->all();
        $defaultModel = ModelRegistry::where('is_default', true)->value('key')
            ?? ($modelKeys[0] ?? null);
        $modules = Module::query()
            ->where(fn ($query) => $query->where('slug', 'like', 'l1-alphabet-%')->orWhere('slug', 'like', 'l1-numbers-%'))
            ->with('items.sign')
            ->orderBy('position')
            ->get()
            ->keyBy('slug');

        $hasAlphabet = $modules->keys()->contains(fn (string $slug) => str_starts_with($slug, 'l1-alphabet-'));
        $hasNumbers = $modules->keys()->contains(fn (string $slug) => str_starts_with($slug, 'l1-numbers-'));
        if (! $hasAlphabet || ! $hasNumbers) {
            $this->command?->warn('Base modules are missing; run SignSeeder and ModuleSeeder first. Skipping demo data.');

            return;
        }

        DB::transaction(function () use ($admin, $defaultModel, $modelKeys, $modules) {
            $this->removeLegacyDemoParents();
            [$teachers, $students] = $this->seedPeople($admin);
            $classes = $this->seedClasses($teachers, $students);
            $this->seedAssignments($classes, $modules);
            $assessments = $this->seedAssessments($modules);
            $this->seedAttemptsAndSrs($students, $modules, $defaultModel, $modelKeys, $assessments);
            $this->seedMilestonesAndCheckins($students, $modules);
            $this->seedThreads($teachers, $students);
            $this->seedFeedback($teachers, $students, $modules);
            $this->seedAnnouncementsAndInvites($teachers, $classes);
            $this->seedSignMedia();
            $this->seedApiToken($teachers);
        });

        $this->command?->info('Demo data seeded idempotently (password for demo accounts: '.self::PASSWORD.').');
    }

    /** Remove the earlier parent/guardian demo records so the demo is a pure university cohort. */
    private function removeLegacyDemoParents(): void
    {
        $parentIds = User::withTrashed()->whereIn('email', [
            'demo.parent.rohani@example.test',
            'demo.parent.cheekeong@example.test',
            'demo.parent.vasanthi@example.test',
            'demo.parent.faizal@example.test',
        ])->pluck('id');

        if ($parentIds->isEmpty()) {
            return;
        }

        DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->whereIn('notifiable_id', $parentIds)
            ->delete();

        $guardianIds = GuardianProfile::whereIn('user_id', $parentIds)->pluck('id');
        if ($guardianIds->isNotEmpty()) {
            GuardianLink::whereIn('guardian_profile_id', $guardianIds)->delete();
            GuardianProfile::whereIn('id', $guardianIds)->delete();
        }

        $threadIds = Thread::withTrashed()->whereIn('created_by', $parentIds)->pluck('id');
        if ($threadIds->isNotEmpty()) {
            Message::withTrashed()->whereIn('thread_id', $threadIds)->forceDelete();
        }
        Thread::withTrashed()->whereIn('created_by', $parentIds)->forceDelete();
        Feedback::withTrashed()->whereIn('author_id', $parentIds)->forceDelete();

        User::withTrashed()->whereIn('id', $parentIds)->forceDelete();
    }

    /**
     * @return array{0: array<string, User>, 1: array<string, User>}
     */
    private function seedPeople(?User $admin): array
    {
        $teacherDefs = [
            'nurul' => ['name' => 'Dr. Nurul Huda binti Hassan', 'email' => 'demo.teacher.nurul@example.test', 'school' => 'Universiti Seri Damai'],
            'weiming' => ['name' => 'Dr. Tan Wei Ming', 'email' => 'demo.teacher.weiming@example.test', 'school' => 'Universiti Seri Damai'],
        ];
        $studentDefs = [
            'aisyah' => ['name' => 'Aisyah binti Rahman', 'email' => 'demo.student.aisyah@example.test', 'class' => 'DEMO1A', 'onboarded' => true],
            'ahmad_danial' => ['name' => 'Ahmad Danial bin Rahman', 'email' => 'demo.student.danial@example.test', 'class' => 'DEMO1A', 'onboarded' => true],
            'lim_mei_xin' => ['name' => 'Lim Mei Xin', 'email' => 'demo.student.meixin@example.test', 'class' => 'DEMO1A', 'onboarded' => true],
            'izzati' => ['name' => 'Nurul Izzati binti Kamal', 'email' => 'demo.student.izzati@example.test', 'class' => 'DEMO1A', 'onboarded' => false],
            'arjun' => ['name' => 'Arjun Nair', 'email' => 'demo.student.arjun@example.test', 'class' => 'DEMO1A', 'onboarded' => true],
            'siti_sarah' => ['name' => 'Siti Sarah binti Zulkifli', 'email' => 'demo.student.sarah@example.test', 'class' => 'DEMO1A', 'onboarded' => true],
            'haziq' => ['name' => 'Muhammad Haziq bin Roslan', 'email' => 'demo.student.haziq@example.test', 'class' => 'DEMO2B', 'onboarded' => true],
            'jia_hui' => ['name' => 'Tan Jia Hui', 'email' => 'demo.student.jiahui@example.test', 'class' => 'DEMO2B', 'onboarded' => true],
            'kavitha_devi' => ['name' => 'Kavitha Devi a/p Ramesh', 'email' => 'demo.student.kavitha@example.test', 'class' => 'DEMO2B', 'onboarded' => true],
            'nur_insyirah' => ['name' => 'Nur Insyirah binti Faizal', 'email' => 'demo.student.insyirah@example.test', 'class' => 'DEMO2B', 'onboarded' => true],
            'lim_jia_hao' => ['name' => 'Lim Jia Hao', 'email' => 'demo.student.jiahao@example.test', 'class' => 'DEMO2B', 'onboarded' => true],
            'danish' => ['name' => 'Danish Hakim bin Azman', 'email' => 'demo.student.danish@example.test', 'class' => 'DEMO2B', 'onboarded' => false],
        ];
        $teachers = [];
        foreach ($teacherDefs as $key => $def) {
            $teacher = $this->upsertUser($def['email'], $def['name'], Role::Teacher, '2026-12-01 09:00:00');
            TeacherProfile::updateOrCreate(['user_id' => $teacher->id], [
                'school' => $def['school'],
                'verified_at' => Carbon::parse('2026-12-01 09:15:00'),
                'verified_by' => $admin?->id,
            ]);
            $teachers[$key] = $teacher;
        }

        $students = [];
        foreach ($studentDefs as $key => $def) {
            $student = $this->upsertUser($def['email'], $def['name'], Role::Student, '2026-12-01 09:30:00');
            $profile = $student->studentProfile()->firstOrNew();
            $profile->user_id = $student->id;
            $profile->level = 'L1';
            $profile->baseline = $def['onboarded']
                ? ['onboarded_at' => Carbon::parse('2026-12-02 18:00:00')->toIso8601String(), 'source' => 'demo']
                : null;
            $profile->guardian_consent_at = null;
            $profile->save();
            $students[$key] = $student;
        }

        return [$teachers, $students];
    }

    /**
     * @param  array<string, User>  $teachers
     * @param  array<string, User>  $students
     * @return array<string, ClassRoom>
     */
    private function seedClasses(array $teachers, array $students): array
    {
        $classDefs = [
            'DEMO1A' => ['teacher' => 'nurul', 'name' => 'Tahun 1 Universiti — Kumpulan A', 'description' => 'Kelas tutorial Bahasa Isyarat Malaysia untuk pelajar tahun pertama universiti (Kumpulan A).', 'joined' => '2026-12-02 09:00:00'],
            'DEMO2B' => ['teacher' => 'weiming', 'name' => 'Tahun 1 Universiti — Kumpulan B', 'description' => 'Kelas tutorial Bahasa Isyarat Malaysia untuk pelajar tahun pertama universiti (Kumpulan B).', 'joined' => '2026-12-03 09:00:00'],
        ];
        $studentClasses = [
            'aisyah' => 'DEMO1A', 'ahmad_danial' => 'DEMO1A', 'lim_mei_xin' => 'DEMO1A',
            'izzati' => 'DEMO1A', 'arjun' => 'DEMO1A', 'siti_sarah' => 'DEMO1A',
            'haziq' => 'DEMO2B', 'jia_hui' => 'DEMO2B', 'kavitha_devi' => 'DEMO2B',
            'nur_insyirah' => 'DEMO2B', 'lim_jia_hao' => 'DEMO2B', 'danish' => 'DEMO2B',
        ];

        $classes = [];
        foreach ($classDefs as $code => $def) {
            $class = ClassRoom::updateOrCreate(['code' => $code], [
                'teacher_id' => $teachers[$def['teacher']]->id,
                'name' => $def['name'],
                'description' => $def['description'],
                'level' => 'L1',
            ]);
            $this->stamp($class, Carbon::parse('2026-12-01 08:00:00'));
            $classes[$code] = $class;
        }

        foreach ($studentClasses as $studentKey => $classCode) {
            $member = ClassMember::updateOrCreate(
                ['class_id' => $classes[$classCode]->id, 'student_id' => $students[$studentKey]->id],
                ['status' => 'active', 'joined_at' => Carbon::parse($classDefs[$classCode]['joined'])],
            );
            $this->stamp($member, Carbon::parse($classDefs[$classCode]['joined']));
        }

        return $classes;
    }

    /**
     * @param  array<string, ClassRoom>  $classes
     * @param  Collection<string, Module>  $modules
     */
    private function seedAssignments(array $classes, $modules): void
    {
        $defs = [
            'DEMO1A' => ['l1-alphabet-' => '2026-12-24 23:59:00', 'l1-numbers-' => '2026-12-27 23:59:00'],
            'DEMO2B' => ['l1-alphabet-' => '2026-12-23 23:59:00', 'l1-numbers-' => '2026-12-26 23:59:00'],
        ];

        foreach ($defs as $classCode => $dueByFamily) {
            $class = $classes[$classCode];
            foreach ($modules as $module) {
                $due = str_starts_with($module->slug, 'l1-alphabet-')
                    ? $dueByFamily['l1-alphabet-']
                    : $dueByFamily['l1-numbers-'];
                $assignment = ModuleAssignment::updateOrCreate(
                    ['module_id' => $module->id, 'class_id' => $class->id, 'student_id' => null],
                    [
                        'assigned_by' => $class->teacher_id,
                        'due_at' => Carbon::parse($due),
                        'unlock_threshold' => 80,
                        'required_model_version' => null,
                    ],
                );
                $this->stamp($assignment, Carbon::parse('2026-12-03 09:00:00'));
            }
        }
    }

    /**
     * @param  Collection<string, Module>  $modules
     * @return array<string, int|null> assessment id per module slug
     */
    private function seedAssessments($modules): array
    {
        $ids = [];
        foreach ($modules as $module) {
            $rows = [
                ['title' => $module->title.' drill', 'type' => 'drill'],
                ['title' => $module->title.' assessment', 'type' => 'assessment'],
            ];
            foreach ($rows as $row) {
                $assessment = Assessment::updateOrCreate(
                    ['module_id' => $module->id, 'title' => $row['title']],
                    ['type' => $row['type'], 'pass_threshold' => 80, 'config' => ['prompts' => $module->items()->count()]],
                );
                $this->stamp($assessment, Carbon::parse('2026-12-03 09:30:00'));
            }
            $ids[$module->id] = Assessment::where('module_id', $module->id)
                ->where('type', 'assessment')
                ->value('id');
        }

        return $ids;
    }

    /**
     * @param  array<string, User>  $students
     * @param  Collection<string, Module>  $modules
     * @param  array<int, string>  $modelKeys
     * @param  array<string, int|null>  $assessments
     */
    private function seedAttemptsAndSrs(array $students, $modules, ?string $defaultModel, array $modelKeys, array $assessments = []): void
    {
        $demoUserIds = User::where('email', 'like', 'demo.%@example.test')->pluck('id')->all();
        $this->clearDemoHistory($demoUserIds);

        $attemptDefs = [
            ['student' => 'aisyah', 'module' => 'l1-fingerspelling-az', 'at' => '2026-12-10 17:10:00', 'wrong' => ['J', 'Z', 'P'], 'model' => null],
            ['student' => 'aisyah', 'module' => 'l1-numbers-0-10', 'at' => '2026-12-12 20:15:00', 'wrong' => [], 'model' => null],
            ['student' => 'aisyah', 'module' => 'l1-fingerspelling-az', 'at' => '2026-12-18 19:45:00', 'wrong' => ['J'], 'model' => null],
            ['student' => 'ahmad_danial', 'module' => 'l1-numbers-0-10', 'at' => '2026-12-11 16:00:00', 'wrong' => ['0', '7'], 'model' => null],
            ['student' => 'ahmad_danial', 'module' => 'l1-fingerspelling-az', 'at' => '2026-12-15 17:20:00', 'wrong' => ['G', 'H', 'P', 'J', 'O', 'Z'], 'model' => 'static-mlp-fp32-v1'],
            ['student' => 'ahmad_danial', 'module' => 'l1-numbers-0-10', 'at' => '2026-12-19 10:15:00', 'wrong' => ['4'], 'model' => null],
            ['student' => 'lim_mei_xin', 'module' => 'l1-fingerspelling-az', 'at' => '2026-12-09 16:30:00', 'wrong' => ['B', 'D'], 'model' => null],
            ['student' => 'lim_mei_xin', 'module' => 'l1-numbers-0-10', 'at' => '2026-12-13 11:30:00', 'wrong' => ['5'], 'model' => null],
            ['student' => 'lim_mei_xin', 'module' => 'l1-fingerspelling-az', 'at' => '2026-12-17 16:40:00', 'wrong' => [], 'model' => null],
            ['student' => 'izzati', 'module' => 'l1-fingerspelling-az', 'at' => '2026-12-12 09:50:00', 'wrong' => ['B', 'D', 'G', 'H', 'J', 'P', 'O', 'Z', 'S'], 'model' => 'static-mlp-fp32-v1'],
            ['student' => 'izzati', 'module' => 'l1-numbers-0-10', 'at' => '2026-12-16 18:05:00', 'wrong' => ['2', '5', '7'], 'model' => null],
            ['student' => 'izzati', 'module' => 'l1-fingerspelling-az', 'at' => '2026-12-20 18:20:00', 'wrong' => ['J', 'P', 'O', 'Z'], 'model' => null],
            ['student' => 'arjun', 'module' => 'l1-numbers-0-10', 'at' => '2026-12-10 16:20:00', 'wrong' => ['0', '2', '4', '5'], 'model' => null],
            ['student' => 'arjun', 'module' => 'l1-numbers-0-10', 'at' => '2026-12-17 17:40:00', 'wrong' => ['5', '7'], 'model' => null],
            ['student' => 'siti_sarah', 'module' => 'l1-fingerspelling-az', 'at' => '2026-12-08 16:10:00', 'wrong' => [], 'model' => null],
            ['student' => 'siti_sarah', 'module' => 'l1-numbers-0-10', 'at' => '2026-12-14 17:00:00', 'wrong' => [], 'model' => null],
            ['student' => 'haziq', 'module' => 'l1-fingerspelling-az', 'at' => '2026-12-11 14:25:00', 'wrong' => ['G', 'H', 'P', 'J', 'O'], 'model' => 'static-mlp-fp32-v1'],
            ['student' => 'haziq', 'module' => 'l1-numbers-0-10', 'at' => '2026-12-15 15:30:00', 'wrong' => ['2', '5', '7'], 'model' => null],
            ['student' => 'haziq', 'module' => 'l1-fingerspelling-az', 'at' => '2026-12-19 09:30:00', 'wrong' => ['J', 'P', 'Z'], 'model' => null],
            ['student' => 'jia_hui', 'module' => 'l1-fingerspelling-az', 'at' => '2026-12-10 13:10:00', 'wrong' => ['J'], 'model' => null],
            ['student' => 'jia_hui', 'module' => 'l1-numbers-0-10', 'at' => '2026-12-13 14:00:00', 'wrong' => [], 'model' => null],
            ['student' => 'jia_hui', 'module' => 'l1-numbers-0-10', 'at' => '2026-12-18 12:20:00', 'wrong' => ['8'], 'model' => 'static-cnn-int8-v1'],
            ['student' => 'kavitha_devi', 'module' => 'l1-numbers-0-10', 'at' => '2026-12-12 16:30:00', 'wrong' => ['0', '7'], 'model' => null],
            ['student' => 'kavitha_devi', 'module' => 'l1-fingerspelling-az', 'at' => '2026-12-16 17:50:00', 'wrong' => ['G', 'H', 'J', 'P', 'O', 'Z'], 'model' => 'static-mlp-fp32-v1'],
            ['student' => 'kavitha_devi', 'module' => 'l1-numbers-0-10', 'at' => '2026-12-20 13:15:00', 'wrong' => ['4'], 'model' => null],
            ['student' => 'nur_insyirah', 'module' => 'l1-fingerspelling-az', 'at' => '2026-12-09 16:25:00', 'wrong' => ['B', 'D'], 'model' => null],
            ['student' => 'nur_insyirah', 'module' => 'l1-numbers-0-10', 'at' => '2026-12-14 16:00:00', 'wrong' => ['9'], 'model' => null],
            ['student' => 'nur_insyirah', 'module' => 'l1-fingerspelling-az', 'at' => '2026-12-18 15:50:00', 'wrong' => [], 'model' => null],
            ['student' => 'lim_jia_hao', 'module' => 'l1-fingerspelling-az', 'at' => '2026-12-13 10:30:00', 'wrong' => ['B', 'D', 'G', 'H', 'J', 'P', 'O', 'Z', 'S'], 'model' => null],
            ['student' => 'lim_jia_hao', 'module' => 'l1-fingerspelling-az', 'at' => '2026-12-17 10:20:00', 'wrong' => ['G', 'H', 'J', 'P', 'O', 'Z'], 'model' => null],
            ['student' => 'lim_jia_hao', 'module' => 'l1-numbers-0-10', 'at' => '2026-12-19 11:10:00', 'wrong' => ['5', '7'], 'model' => null],
            ['student' => 'danish', 'module' => 'l1-numbers-0-10', 'at' => '2026-12-15 09:00:00', 'wrong' => ['0', '2', '4', '5', '7'], 'model' => null],
            ['student' => 'danish', 'module' => 'l1-fingerspelling-az', 'at' => '2026-12-19 14:40:00', 'wrong' => ['B', 'D', 'G', 'H', 'J', 'K', 'P', 'O', 'Z', 'S'], 'model' => null],
        ];

        usort($attemptDefs, fn (array $a, array $b) => strtotime($a['at']) <=> strtotime($b['at']));

        foreach ($attemptDefs as $def) {
            $student = $students[$def['student']];
            $module = $this->resolveModule($modules, $def['module'], $def['wrong']);
            if (! $module) {
                continue;
            }
            $items = $module->items->sortBy('position')->values();
            $completedAt = Carbon::parse($def['at']);
            $wrong = array_map('strval', $def['wrong']);
            $total = $items->count();
            $correctCount = $items->filter(fn ($item) => ! in_array((string) $item->sign->code, $wrong, true))->count();
            $score = round($correctCount / $total * 100, 2);
            $threshold = (int) $module->unlock_threshold;
            $requestedModel = $def['model'] ?? $defaultModel;
            $model = $requestedModel && in_array($requestedModel, $modelKeys, true) ? $requestedModel : $defaultModel;
            $startedAt = $completedAt->copy()->subMinutes(max(5, (int) ceil($total * 0.35)));

            $attempt = Attempt::updateOrCreate(
                ['user_id' => $student->id, 'module_id' => $module->id, 'completed_at' => $completedAt],
                [
                    'assessment_id' => $assessments[$module->id] ?? null,
                    'score' => $score,
                    'passed' => $score >= $threshold,
                    'status' => 'completed',
                    'model_version' => $model,
                    'started_at' => $startedAt,
                    'completed_at' => $completedAt,
                ],
            );

            DB::table('attempt_frames')->where('attempt_id', $attempt->id)->delete();

            $fallback = $items->first(fn ($item) => $item->sign->model_class !== null)?->sign->model_class ?? '?';
            $frameRows = [];
            $second = 2;
            $seed = crc32($def['student'].$def['module'].$def['at']) % 17;

            foreach ($items as $index => $item) {
                $sign = $item->sign;
                $expected = (string) ($sign->model_class ?? $sign->code);
                $isCorrect = ! in_array((string) $sign->code, $wrong, true);
                $predicted = $isCorrect
                    ? $expected
                    : (self::CONFUSIONS[(string) $sign->code] ?? ($fallback !== $expected ? $fallback : '?'));
                $confidence = $isCorrect
                    ? 0.86 + (($index * 7 + $seed) % 12) / 100
                    : 0.42 + (($index * 5 + $seed) % 28) / 100;

                $frameRows[] = [
                    'attempt_id' => $attempt->id,
                    'frame_index' => $index,
                    'landmarks' => null,
                    'prediction' => json_encode([
                        'label' => $predicted,
                        'correct' => $isCorrect,
                        'sign_id' => $sign->id,
                        'at' => $second,
                    ], JSON_THROW_ON_ERROR),
                    'confidence' => round($confidence, 2),
                    'model_version' => $model,
                    'created_at' => $completedAt->format('Y-m-d H:i:s'),
                ];

                $this->recordSrsTransition((int) $student->id, (int) $sign->id, $isCorrect, $completedAt);
                $second += 3 + (($index + $seed) % 4);
            }

            if ($frameRows !== []) {
                DB::table('attempt_frames')->insert($frameRows);
            }
            $this->stamp($attempt, $startedAt, $completedAt);
        }

        $cardRows = [];
        foreach ($this->srsState as $userId => $signStates) {
            foreach ($signStates as $signId => $state) {
                $cardRows[] = [
                    'user_id' => $userId,
                    'sign_id' => $signId,
                    'stability' => round((float) $state['stability'], 4),
                    'difficulty' => round((float) $state['difficulty'], 4),
                    'reps' => $state['reps'],
                    'lapses' => $state['lapses'],
                    'due_at' => $state['due_at']->format('Y-m-d H:i:s'),
                    'last_grade' => $state['last_grade'],
                    'last_reviewed_at' => $state['last_reviewed_at']->format('Y-m-d H:i:s'),
                    'created_at' => $state['first_reviewed_at']->format('Y-m-d H:i:s'),
                    'updated_at' => $state['last_reviewed_at']->format('Y-m-d H:i:s'),
                ];
            }
        }

        foreach (array_chunk($cardRows, 100) as $chunk) {
            DB::table('srs_cards')->upsert(
                $chunk,
                ['user_id', 'sign_id'],
                ['stability', 'difficulty', 'reps', 'lapses', 'due_at', 'last_grade', 'last_reviewed_at', 'updated_at'],
            );
        }

        $cards = SrsCard::whereIn('user_id', $demoUserIds)->get()->keyBy(fn (SrsCard $card) => $card->user_id.':'.$card->sign_id);
        $reviewRows = [];
        foreach ($this->srsState as $userId => $signStates) {
            foreach ($signStates as $signId => $state) {
                $card = $cards->get($userId.':'.$signId);
                if (! $card) {
                    continue;
                }
                foreach ($state['reviews'] as $review) {
                    $reviewRows[] = [
                        'srs_card_id' => $card->id,
                        'grade' => $review['grade'],
                        'interval_days' => $review['interval_days'],
                        'stability' => $review['stability'],
                        'difficulty' => $review['difficulty'],
                        'reviewed_at' => $review['reviewed_at']->format('Y-m-d H:i:s'),
                        'created_at' => $review['reviewed_at']->format('Y-m-d H:i:s'),
                    ];
                }
            }
        }

        foreach (array_chunk($reviewRows, 100) as $chunk) {
            DB::table('srs_reviews')->insert($chunk);
        }
    }

    private function recordSrsTransition(int $userId, int $signId, bool $correct, Carbon $reviewedAt): void
    {
        $state = &$this->srsState[$userId][$signId];
        if (! isset($state)) {
            $state = [
                'reps' => 0,
                'lapses' => 0,
                'stability' => 0.0,
                'difficulty' => 0.0,
                'last_grade' => null,
                'last_reviewed_at' => $reviewedAt,
                'first_reviewed_at' => $reviewedAt,
                'due_at' => $reviewedAt,
                'reviews' => [],
            ];
        }

        $grade = $correct ? 'good' : 'again';
        if ($state['reps'] === 0) {
            $state['stability'] = $correct ? 2.5 : 0.4;
            $state['difficulty'] = $correct ? 4.5 : 6.5;
        } else {
            $state['stability'] = min(365.0, max(0.2, $state['stability'] * ($correct ? 2.3 : 0.2)));
            $state['difficulty'] = min(10.0, max(1.0, $state['difficulty'] + ($correct ? 0.0 : 1.0)));
        }

        $state['reps']++;
        if (! $correct) {
            $state['lapses']++;
        }
        $state['last_grade'] = $grade;
        $state['last_reviewed_at'] = $reviewedAt;

        $interval = $correct ? round($state['stability'], 2) : 0.0;
        $state['due_at'] = $correct
            ? $reviewedAt->copy()->addDays(max(1, (int) ceil($interval)))
            : $reviewedAt->copy()->addMinutes(10);

        $state['reviews'][] = [
            'grade' => $grade,
            'interval_days' => $interval,
            'stability' => round($state['stability'], 4),
            'difficulty' => round($state['difficulty'], 4),
            'reviewed_at' => $reviewedAt,
        ];
    }

    /** Remove only demo-owned history so changed schedules/texts never leave stale rows. */
    private function clearDemoHistory(array $demoUserIds): void
    {
        $attemptIds = Attempt::withTrashed()->whereIn('user_id', $demoUserIds)->pluck('id');
        if ($attemptIds->isNotEmpty()) {
            DB::table('attempt_frames')->whereIn('attempt_id', $attemptIds)->delete();
        }
        Attempt::withTrashed()->whereIn('user_id', $demoUserIds)->forceDelete();

        $cardIds = SrsCard::whereIn('user_id', $demoUserIds)->pluck('id');
        if ($cardIds->isNotEmpty()) {
            DB::table('srs_reviews')->whereIn('srs_card_id', $cardIds)->delete();
        }
        SrsCard::whereIn('user_id', $demoUserIds)->delete();

        $threadIds = Thread::withTrashed()->whereIn('created_by', $demoUserIds)->pluck('id');
        if ($threadIds->isNotEmpty()) {
            Message::withTrashed()->whereIn('thread_id', $threadIds)->forceDelete();
        }
        Thread::withTrashed()->whereIn('created_by', $demoUserIds)->forceDelete();

        Feedback::withTrashed()->whereIn('author_id', $demoUserIds)->forceDelete();
        DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->whereIn('notifiable_id', $demoUserIds)
            ->delete();
    }

    /**
     * @param  array<string, User>  $students
     * @param  Collection<string, Module>  $modules
     */
    private function seedMilestonesAndCheckins(array $students, $modules): void
    {
        $studentIds = collect($students)->pluck('id')->all();
        Milestone::whereIn('user_id', $studentIds)->delete();
        Checkin::whereIn('user_id', $studentIds)->delete();

        $attempts = Attempt::query()
            ->whereIn('user_id', $studentIds)
            ->where('status', 'completed')
            ->orderBy('completed_at')
            ->get()
            ->groupBy('user_id');

        $milestones = [];
        $checkins = [];
        $weekStarts = [Carbon::parse('2026-11-30'), Carbon::parse('2026-12-07'), Carbon::parse('2026-12-14')];

        foreach ($students as $student) {
            $own = $attempts->get($student->id, collect());
            if ($own->isEmpty()) {
                continue;
            }

            $first = $own->first();
            $milestones[] = [
                'user_id' => $student->id,
                'key' => 'first_attempt',
                'meta' => json_encode(['module_id' => $first->module_id, 'score' => (float) $first->score], JSON_THROW_ON_ERROR),
                'achieved_at' => $first->completed_at->format('Y-m-d H:i:s'),
            ];

            foreach ($modules as $slug => $module) {
                $moduleAttempts = $own->where('module_id', $module->id);
                if ($moduleAttempts->isEmpty()) {
                    continue;
                }

                $best = (float) $moduleAttempts->max('score');
                if ($best >= (int) $module->unlock_threshold) {
                    $milestones[] = [
                        'user_id' => $student->id,
                        'key' => 'module_mastered:'.$slug,
                        'meta' => json_encode(['module_id' => $module->id, 'best' => $best], JSON_THROW_ON_ERROR),
                        'achieved_at' => $moduleAttempts->last()->completed_at->format('Y-m-d H:i:s'),
                    ];
                }
            }

            if ($own->count() >= 3) {
                $milestones[] = [
                    'user_id' => $student->id,
                    'key' => 'practice_streak_3',
                    'meta' => json_encode(['attempts' => $own->count()], JSON_THROW_ON_ERROR),
                    'achieved_at' => $own->values()[2]->completed_at->format('Y-m-d H:i:s'),
                ];
            }

            foreach ($weekStarts as $index => $weekStart) {
                $checkins[] = [
                    'user_id' => $student->id,
                    'week_start' => $weekStart->toDateString(),
                    'streak_days' => min(7, 2 + $index + ($own->count() % 3)),
                    'minutes' => 15 + ($index * 10) + (($own->count() * 3) % 25),
                    'meta' => json_encode(['source' => 'demo'], JSON_THROW_ON_ERROR),
                    'created_at' => $weekStart->copy()->addDays(6)->format('Y-m-d H:i:s'),
                    'updated_at' => $weekStart->copy()->addDays(6)->format('Y-m-d H:i:s'),
                ];
            }
        }

        foreach (array_chunk($milestones, 100) as $chunk) {
            DB::table('milestones')->insert($chunk);
        }
        foreach (array_chunk($checkins, 100) as $chunk) {
            DB::table('checkins')->insert($chunk);
        }
    }

    /**
     * @param  array<string, User>  $teachers
     */
    private function seedApiToken(array $teachers): void
    {
        $teacher = $teachers['nurul'];
        $teacher->tokens()->where('name', 'demo-seed')->delete();
        $token = $teacher->createToken('demo-seed', ['*']);

        $this->command?->info('Demo API token ('.$teacher->email.'): '.$token->plainTextToken);
    }

    /**
     * @param  array<string, User>  $teachers
     * @param  array<string, User>  $students
     */
    private function seedThreads(array $teachers, array $students): void
    {
        $defs = [
            [
                'class' => 'DEMO1A',
                'creator' => 'aisyah',
                'subject' => 'Strategi menjawab soalan J dan Z untuk kuiz kursus',
                'messages' => [
                    ['sender' => 'aisyah', 'body' => 'Dr., untuk kuiz kursus minggu depan, adakah huruf J dan Z selalu keluar dalam soalan praktikal? Saya masih keliru membezakan gerakannya.', 'at' => '2026-12-17 19:20:00', 'read' => '2026-12-17 19:45:00'],
                    ['sender' => 'nurul', 'body' => 'J ada gerakan melengkung seperti cangkuk, Z pula bergerak secara mendatar. Untuk kuiz kursus, fokus pada bentuk tangan dan arah gerakan. Cuba rekod dua kali dan bandingkan transkrip gloss.', 'at' => '2026-12-17 20:05:00', 'read' => '2026-12-17 20:25:00'],
                    ['sender' => 'aisyah', 'body' => 'Baik Dr., saya akan cuba semula malam ini selepas ulang kaji. Terima kasih!', 'at' => '2026-12-17 20:30:00', 'read' => null],
                ],
            ],
            [
                'class' => 'DEMO2B',
                'creator' => 'haziq',
                'subject' => 'Nombor 7 dan 8 untuk tugasan kursus',
                'messages' => [
                    ['sender' => 'haziq', 'body' => 'Dr., model selalu baca nombor 7 sebagai 1 semasa saya merakam tugasan kursus. Ada cadangan?', 'at' => '2026-12-18 18:05:00', 'read' => '2026-12-18 18:35:00'],
                    ['sender' => 'weiming', 'body' => 'Pastikan jari telunjuk lurus dan ibu jari rapat, dan duduk di tempat yang cukup cahaya supaya kamera menangkap isyarat dengan jelas.', 'at' => '2026-12-18 19:15:00', 'read' => '2026-12-18 19:30:00'],
                ],
            ],
            [
                'class' => 'DEMO1A',
                'creator' => 'arjun',
                'subject' => 'Latihan tambahan sebelum kuiz kursus',
                'messages' => [
                    ['sender' => 'arjun', 'body' => 'Bolehkah saya dapat latihan tambahan untuk nombor 0–5 sebelum kuiz minggu depan?', 'at' => '2026-12-19 09:10:00', 'read' => '2026-12-19 09:40:00'],
                    ['sender' => 'nurul', 'body' => 'Sudah saya tambah dalam modul Nombor 0–10. Ulang dua pusingan ya, dan rujuk nota gloss jika masih keliru.', 'at' => '2026-12-19 10:00:00', 'read' => null],
                ],
            ],
            [
                'class' => 'DEMO2B',
                'creator' => 'lim_jia_hao',
                'subject' => 'Jadual tutorial minggu depan',
                'messages' => [
                    ['sender' => 'lim_jia_hao', 'body' => 'Dr., sesi tutorial minggu depan dibuat secara bersemuka atau dalam talian?', 'at' => '2026-12-20 08:20:00', 'read' => '2026-12-20 08:50:00'],
                    ['sender' => 'weiming', 'body' => 'Bersemuka di makmal bahasa, Khamis pukul 2 petang. Bawa sekali nota gloss untuk perbincangan tugasan.', 'at' => '2026-12-20 09:05:00', 'read' => '2026-12-20 09:20:00'],
                ],
            ],
        ];

        foreach ($defs as $def) {
            $class = ClassRoom::where('code', $def['class'])->firstOrFail();
            $creator = $students[$def['creator']];
            $thread = Thread::updateOrCreate(
                ['class_id' => $class->id, 'created_by' => $creator->id, 'subject' => $def['subject']],
                [],
            );
            $lastAt = Carbon::parse($def['messages'][0]['at']);
            foreach ($def['messages'] as $messageDef) {
                $sender = $teachers[$messageDef['sender']] ?? $students[$messageDef['sender']];
                $message = Message::updateOrCreate(
                    ['thread_id' => $thread->id, 'sender_id' => $sender->id, 'body' => $messageDef['body']],
                    ['read_at' => $messageDef['read'] ? Carbon::parse($messageDef['read']) : null],
                );
                $at = Carbon::parse($messageDef['at']);
                $this->stamp($message, $at);
                $lastAt = $at;
            }
            $this->stamp($thread, Carbon::parse($def['messages'][0]['at'])->subMinutes(5), $lastAt);
        }
    }

    /**
     * @param  array<string, User>  $teachers
     * @param  array<string, User>  $students
     * @param  Collection<string, Module>  $modules
     */
    private function seedFeedback(array $teachers, array $students, $modules): void
    {
        $defs = [
            [
                'author' => ['student', 'aisyah'],
                'student' => null,
                'module' => 'l1-fingerspelling-az',
                'subject' => 'Contoh video J dan Z untuk kuiz kursus',
                'body' => 'Saya perlukan contoh video untuk J dan Z sebagai persediaan kuiz kursus.',
                'at' => '2026-12-17 19:25:00',
                'reply' => null,
                'replier' => null,
                'replied_at' => null,
                'status' => 'open',
            ],
            [
                'author' => ['student', 'ahmad_danial'],
                'student' => null,
                'module' => 'l1-numbers-0-10',
                'subject' => 'Nombor 0 dan 7 keliru',
                'body' => 'Saya selalu keliru antara nombor 0 dan 7 semasa latihan.',
                'at' => '2026-12-19 08:30:00',
                'reply' => 'Cuba perhatikan bentuk bulat untuk 0 dan sudut tajam untuk 7. Ulang modul Nombor 0–10 sekali lagi ya.',
                'replier' => 'nurul',
                'replied_at' => '2026-12-19 16:20:00',
                'status' => 'resolved',
            ],
            [
                'author' => ['student', 'haziq'],
                'student' => null,
                'module' => 'l1-numbers-0-10',
                'subject' => 'Nombor 7 dibaca sebagai 1 dalam tugasan kursus',
                'body' => 'Model selalu salah baca nombor 7 saya semasa merakam tugasan kursus.',
                'at' => '2026-12-18 18:10:00',
                'reply' => 'Cuba pastikan jari telunjuk lurus dan ibu jari rapat, dan rakam di tempat yang cukup cahaya supaya model dapat membaca isyarat dengan tepat.',
                'replier' => 'weiming',
                'replied_at' => '2026-12-19 11:00:00',
                'status' => 'resolved',
            ],
            [
                'author' => ['student', 'lim_mei_xin'],
                'student' => null,
                'module' => 'l1-fingerspelling-az',
                'subject' => 'Maklum balas prestasi fingerspelling',
                'body' => 'Boleh Dr. beri maklum balas tentang prestasi saya dalam fingerspelling?',
                'at' => '2026-12-20 10:15:00',
                'reply' => null,
                'replier' => null,
                'replied_at' => null,
                'status' => 'open',
            ],
            [
                'author' => ['student', 'nur_insyirah'],
                'student' => null,
                'module' => 'l1-fingerspelling-az',
                'subject' => 'Cadangan video contoh untuk tugasan kursus',
                'body' => 'Mungkin boleh tambah video contoh untuk setiap huruf bagi membantu tugasan kursus.',
                'at' => '2026-12-19 17:00:00',
                'reply' => null,
                'replier' => null,
                'replied_at' => null,
                'status' => 'open',
            ],
        ];

        foreach ($defs as $def) {
            $author = $students[$def['author'][1]];
            $studentId = $def['student'] ? $students[$def['student']]->id : null;
            $module = $def['module'] ? $this->resolveModule($modules, $def['module']) : null;
            $replier = $def['replier'] ? $teachers[$def['replier']]->id : null;
            $repliedAt = $def['replied_at'] ? Carbon::parse($def['replied_at']) : null;

            $feedback = Feedback::updateOrCreate(
                [
                    'author_id' => $author->id,
                    'student_id' => $studentId,
                    'module_id' => $module?->id,
                    'subject' => $def['subject'],
                ],
                [
                    'body' => $def['body'],
                    'status' => $def['status'],
                    'reply' => $def['reply'],
                    'replied_by' => $replier,
                    'replied_at' => $repliedAt,
                ],
            );
            $at = Carbon::parse($def['at']);
            $this->stamp($feedback, $at, $repliedAt ?? $at);

            if ($feedback->reply !== null) {
                $alreadyNotified = $author->notifications()
                    ->where('type', FeedbackReplied::class)
                    ->get()
                    ->contains(fn ($notification) => (int) ($notification->data['feedback_id'] ?? 0) === $feedback->id);
                if (! $alreadyNotified) {
                    $author->notify(new FeedbackReplied($feedback));
                    $notification = $author->notifications()->where('type', FeedbackReplied::class)->latest('created_at')->first();
                    if ($notification && $repliedAt) {
                        $notification->forceFill(['created_at' => $repliedAt, 'updated_at' => $repliedAt])->saveQuietly();
                    }
                }
            }
        }
    }

    /**
     * @param  array<string, User>  $teachers
     * @param  array<string, ClassRoom>  $classes
     */
    private function seedAnnouncementsAndInvites(array $teachers, array $classes): void
    {
        $classIds = array_values(array_map(fn (ClassRoom $class) => $class->id, $classes));
        Announcement::withTrashed()->whereIn('class_id', $classIds)->forceDelete();

        $announcements = [
            ['class' => 'DEMO1A', 'author' => 'nurul', 'title' => 'Kuiz fingerspelling kursus', 'body' => 'Kuiz pendek A–Z akan diadakan Jumaat pukul 10 pagi di makmal bahasa. Ulang kaji huruf J, Z, G dan H.', 'at' => '2026-12-18 08:00:00'],
            ['class' => 'DEMO1A', 'author' => 'nurul', 'title' => 'Cuti hujung minggu', 'body' => 'Tiada tutorial hujung minggu ini. Teruskan ulang kaji 15 minit sehari melalui modul dalam talian.', 'at' => '2026-12-20 08:00:00'],
            ['class' => 'DEMO2B', 'author' => 'weiming', 'title' => 'Tugasan kursus nombor 0–10', 'body' => 'Sila siapkan satu pusingan modul Nombor 0–10 sebelum sesi tutorial Khamis.', 'at' => '2026-12-19 08:30:00'],
            ['class' => 'DEMO2B', 'author' => 'weiming', 'title' => 'Pendaftaran program isyarat universiti', 'body' => 'Pendaftaran program isyarat antara fakulti dibuka sehingga 31 Disember. Hubungi Dr. Tan untuk maklumat lanjut.', 'at' => '2026-12-20 09:00:00'],
        ];

        foreach ($announcements as $def) {
            $class = $classes[$def['class']];
            $at = Carbon::parse($def['at']);
            $announcement = Announcement::updateOrCreate(
                ['class_id' => $class->id, 'title' => $def['title']],
                ['author_id' => $teachers[$def['author']]->id, 'body' => $def['body'], 'published_at' => $at],
            );
            $this->stamp($announcement, $at);
        }

        $invites = [
            'DEMOINV1' => ['class' => 'DEMO1A', 'teacher' => 'nurul'],
            'DEMOINV2' => ['class' => 'DEMO2B', 'teacher' => 'weiming'],
        ];
        foreach ($invites as $code => $def) {
            $invite = Invite::updateOrCreate(
                ['code' => $code],
                [
                    'class_id' => $classes[$def['class']]->id,
                    'created_by' => $teachers[$def['teacher']]->id,
                    'expires_at' => now()->addDays(14),
                    'used_at' => null,
                ],
            );
            $this->stamp($invite, now()->subDays(2));
        }
    }

    private function seedSignMedia(): void
    {
        $signs = Sign::whereIn('code', ['A', 'B', '1'])->get()->keyBy('code');
        if ($signs->count() < 3) {
            $this->command?->warn('Signs A/B/1 missing; skipping sign media fixtures.');

            return;
        }

        // The `signs` disk is local in dev and Supabase-backed in prod (SIGNS_DISK_DRIVER),
        // so demo media survives ephemeral container rebuilds on Render.
        $disk = Storage::disk('signs');

        foreach (SignAsset::where('kind', 'video')->where('path', 'like', 'signs/demo/%')->get() as $videoAsset) {
            $disk->delete($videoAsset->path);
            $videoAsset->delete();
        }
        $disk->delete('signs/demo/a-demo.webm');

        $files = [
            'signs/demo/a-diagram.svg' => $this->skeletonSvg('A'),
            'signs/demo/b-skeleton.svg' => $this->skeletonSvg('B'),
            'signs/demo/1-skeleton.svg' => $this->skeletonSvg('1'),
        ];

        foreach ($files as $path => $contents) {
            $disk->makeDirectory(dirname($path));
            $disk->put($path, $contents);
        }

        $assets = [
            ['sign' => 'A', 'kind' => 'diagram', 'path' => 'signs/demo/a-diagram.svg', 'mime' => 'image/svg+xml', 'meta' => ['variant' => 'Demo MSL']],
            ['sign' => 'B', 'kind' => 'skeleton', 'path' => 'signs/demo/b-skeleton.svg', 'mime' => 'image/svg+xml', 'meta' => ['variant' => 'Demo MSL']],
            ['sign' => '1', 'kind' => 'skeleton', 'path' => 'signs/demo/1-skeleton.svg', 'mime' => 'image/svg+xml', 'meta' => ['variant' => 'Demo MSL']],
        ];

        foreach ($assets as $asset) {
            $signAsset = SignAsset::updateOrCreate(
                ['sign_id' => $signs[$asset['sign']]->id, 'kind' => $asset['kind'], 'path' => $asset['path']],
                ['disk' => 'signs', 'mime' => $asset['mime'], 'meta' => $asset['meta']],
            );
            $this->stamp($signAsset, Carbon::parse('2026-12-19 12:00:00'));
        }
    }

    private function skeletonSvg(string $label): string
    {
        $points = [
            [160, 185], [153, 151], [146, 118], [143, 89], [145, 66], [133, 138],
            [123, 105], [113, 84], [106, 67], [156, 134], [156, 96], [160, 71],
            [163, 50], [180, 138], [193, 109], [203, 84], [210, 65], [200, 151],
            [213, 126], [223, 105], [232, 88],
        ];
        $bones = [[0, 1], [1, 2], [2, 3], [3, 4], [0, 5], [5, 6], [6, 7], [7, 8], [5, 9], [9, 10], [10, 11], [11, 12], [9, 13], [13, 14], [14, 15], [15, 16], [13, 17], [17, 18], [18, 19], [19, 20], [0, 17]];
        $lines = '';
        foreach ($bones as [$a, $b]) {
            $lines .= '<line x1="'.$points[$a][0].'" y1="'.$points[$a][1].'" x2="'.$points[$b][0].'" y2="'.$points[$b][1].'" stroke="#e8a33d" stroke-width="3" stroke-linecap="round"/>';
        }
        $nodes = '';
        foreach ($points as [$x, $y]) {
            $nodes .= '<circle cx="'.$x.'" cy="'.$y.'" r="5" fill="#f4f1ea"/>';
        }
        $safeLabel = htmlspecialchars($label, ENT_QUOTES | ENT_XML1, 'UTF-8');

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 220" width="320" height="220" role="img" aria-label="Demo hand skeleton {$safeLabel}">
  <rect width="320" height="220" fill="#05060a"/>
  <rect x="8" y="8" width="304" height="204" fill="none" stroke="#272a55" stroke-dasharray="4 4"/>
  {$lines}
  {$nodes}
  <text x="16" y="202" fill="#a9abbd" font-family="monospace" font-size="12">DEMO SIGN {$safeLabel} // JARISIGN</text>
</svg>
SVG;
    }

    private function upsertUser(string $email, string $name, Role $role, string $verifiedAt, ?string $phone = null): User
    {
        $user = User::withTrashed()->where('email', $email)->first();
        $verified = Carbon::parse($verifiedAt);

        if (! $user) {
            $user = new User([
                'name' => $name,
                'email' => $email,
                'password' => self::PASSWORD,
                'role' => $role,
                'phone' => $phone,
            ]);
            $user->forceFill(['email_verified_at' => $verified]);
            $user->save();

            return $user;
        }

        if ($user->trashed()) {
            $user->restore();
        }
        $user->fill(['name' => $name, 'role' => $role, 'phone' => $phone]);
        if (! Hash::check(self::PASSWORD, (string) $user->password)) {
            $user->password = self::PASSWORD;
        }
        if ($user->email_verified_at === null) {
            $user->email_verified_at = $verified;
        }
        if ($user->isDirty()) {
            $user->save();
        }

        return $user;
    }

    /**
     * Map a legacy whole-set demo slug to the single-sign module that holds the
     * first focused/wrong sign, falling back to the first module of that family.
     *
     * @param  Collection<string, Module>  $modules
     * @param  array<int, string>  $focus
     */
    private function resolveModule($modules, string $legacySlug, array $focus = []): ?Module
    {
        $prefix = str_starts_with($legacySlug, 'l1-numbers') ? 'l1-numbers-' : 'l1-alphabet-';
        $candidates = $modules->filter(fn (Module $module) => str_starts_with($module->slug, $prefix))->values();
        $focus = array_map('strval', $focus);
        foreach ($candidates as $candidate) {
            if ($candidate->items->contains(fn ($item) => in_array((string) $item->sign->code, $focus, true))) {
                return $candidate;
            }
        }

        return $candidates->first();
    }

    private function stamp(Model $model, Carbon $createdAt, ?Carbon $updatedAt = null): void
    {
        $model->forceFill([
            'created_at' => $createdAt,
            'updated_at' => $updatedAt ?? $createdAt,
        ])->saveQuietly();
    }
}
