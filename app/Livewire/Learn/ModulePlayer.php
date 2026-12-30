<?php

namespace App\Livewire\Learn;

use App\Enums\Role;
use App\Models\Attempt;
use App\Models\ModelRegistry;
use App\Models\Module;
use App\Models\ModuleAssignment;
use App\Services\Attempts\AttemptService;
use App\Services\Transcript\GlossTranscript;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class ModulePlayer extends Component
{
    public Module $module;

    /** intro | drill | result */
    #[Locked]
    public string $phase = 'intro';

    #[Locked]
    public int $index = 0;

    /** @var array<int, array{sign_id: int, predicted: string, confidence: float|null, at: int, attempts: int, first_predicted: string|null}> */
    #[Locked]
    public array $responses = [];

    /** @var array<int, int> */
    #[Locked]
    public array $misses = [];

    /** @var array<int, string> */
    #[Locked]
    public array $firstMisses = [];

    /** @var array{predicted: string, confidence: float|null}|null */
    public ?array $feedback = null;

    #[Locked]
    public string $token = '';

    #[Locked]
    public string $modelVersion = '';

    /** @var array<string, mixed> */
    #[Locked]
    public array $result = [];

    #[Locked]
    public int $attemptId = 0;

    #[Locked]
    public float $startedAt = 0.0;

    public string $error = '';

    public function mount(Module $module): void
    {
        $this->authorize('view', $module);
        $this->module = $module;
        $this->modelVersion = (string) ($this->pinnedModelKey()
            ?? ModelRegistry::where('is_default', true)->value('key')
            ?? '');

        // Single-sign modules skip the intro so picking a letter starts the drill directly.
        if ($this->items()->count() === 1) {
            $this->startDrill();
        }
    }

    private function items()
    {
        return $this->module->items()->with('sign')->get()
            ->filter(fn ($item) => $item->sign !== null)
            ->values();
    }

    /** Assignment-pinned model version (required_model_version) if any; overrides the session switcher. */
    public function pinnedModelKey(): ?string
    {
        $user = auth()->user();
        if ($user->role !== Role::Student) {
            return null;
        }

        $classIds = $user->memberships()->where('status', 'active')->pluck('class_id');

        return ModuleAssignment::query()
            ->where('module_id', $this->module->id)
            ->whereNotNull('required_model_version')
            ->where(fn ($query) => $query->where('student_id', $user->id)->orWhereIn('class_id', $classIds))
            ->orderByRaw('student_id is null')
            ->latest('id')
            ->value('required_model_version');
    }

    public function startDrill(): void
    {
        $this->authorize('view', $this->module);

        if ($this->items()->isEmpty()) {
            $this->error = 'This module has no signs yet.';

            return;
        }

        $this->reset('responses', 'result', 'error', 'attemptId', 'misses', 'firstMisses', 'feedback');
        $this->index = 0;
        $this->phase = 'drill';
        $this->token = Str::random(8);
        $this->startedAt = microtime(true);
    }

    #[On('capture-model')]
    public function captureModel(string $key): void
    {
        if ($this->pinnedModelKey() !== null) {
            return;
        }

        if (ModelRegistry::where('key', $key)->exists()) {
            $this->modelVersion = $key;
        }
    }

    #[On('capture-result')]
    // shortcut: predictions come from browser inference by design (no server-side inference), so scores trust the client.
    public function recordCapture(int $signId, string $predicted, float|int|null $confidence = null, ?string $token = null): void
    {
        if ($this->phase !== 'drill' || $token === null || ! hash_equals($this->token, $token)) {
            return;
        }

        $current = $this->items()->get($this->index);
        if (! $current || $current->sign_id !== $signId) {
            return;
        }

        $this->storeResponse($signId, $predicted, $confidence === null ? null : (float) $confidence);
    }

    #[On('capture-miss')]
    public function recordMiss(int $signId, string $predicted, float|int|null $confidence = null, ?string $token = null): void
    {
        if ($this->phase !== 'drill' || $token === null || ! hash_equals($this->token, $token)) {
            return;
        }

        $current = $this->items()->get($this->index);
        if (! $current || $current->sign_id !== $signId) {
            return;
        }

        $this->misses[$signId] = ($this->misses[$signId] ?? 0) + 1;
        $this->firstMisses[$signId] ??= $predicted;
        $this->feedback = [
            'predicted' => $predicted,
            'confidence' => $confidence === null ? null : (float) $confidence,
        ];
    }

    public function skip(): void
    {
        $this->feedback = null;
        if ($this->phase !== 'drill') {
            return;
        }

        $current = $this->items()->get($this->index);
        if (! $current) {
            return;
        }

        $this->storeResponse($current->sign_id, '-', null);
    }

    private function storeResponse(int $signId, string $predicted, ?float $confidence): void
    {
        $this->responses[] = [
            'sign_id' => $signId,
            'predicted' => $predicted,
            'confidence' => $confidence,
            'at' => max(0, (int) round(microtime(true) - $this->startedAt)),
            'attempts' => 1 + ($this->misses[$signId] ?? 0),
            'first_predicted' => $this->firstMisses[$signId] ?? null,
        ];
        $this->feedback = null;

        if ($this->index + 1 < $this->items()->count()) {
            $this->index++;
            $this->token = Str::random(8);
        } else {
            $this->finish();
        }
    }

    public function finish(): void
    {
        if ($this->phase !== 'drill' || count($this->responses) === 0) {
            return;
        }

        $payload = [
            'module_id' => $this->module->id,
            'model_version' => $this->modelVersion,
            'started_at' => $this->startedAt > 0 ? date('c', (int) $this->startedAt) : null,
            'responses' => $this->responses,
        ];

        try {
            $validated = Validator::make($payload, [
                'module_id' => ['required', 'integer'],
                'model_version' => ['required', 'string', 'max:32', Rule::exists('model_registry', 'key')],
                'started_at' => ['nullable', 'date'],
                'responses' => ['required', 'array', 'min:1', 'max:200'],
                'responses.*.sign_id' => ['required', 'integer', 'exists:signs,id'],
                'responses.*.predicted' => ['required', 'string', 'max:32'],
                'responses.*.confidence' => ['nullable', 'numeric', 'between:0,1'],
                'responses.*.at' => ['nullable', 'numeric', 'min:0', 'max:86400'],
                'responses.*.attempts' => ['nullable', 'integer', 'min:1', 'max:100'],
                'responses.*.first_predicted' => ['nullable', 'string', 'max:32'],
            ])->validate();
            $recorded = app(AttemptService::class)->record(auth()->user(), $validated);
        } catch (ValidationException $exception) {
            $this->error = collect($exception->errors())->flatten()->first() ?? 'Could not record the attempt.';

            return;
        }

        $this->attemptId = $recorded['attempt']->id;
        $this->result = [
            'score' => (float) $recorded['attempt']->score,
            'passed' => (bool) $recorded['attempt']->passed,
            'threshold' => $recorded['threshold'],
            'correct_count' => $recorded['correct_count'],
            'total' => $recorded['total'],
            'first_try_correct' => $recorded['first_try_correct_count'],
            'reinforced' => $recorded['reinforced_count'],
        ];
        $this->phase = 'result';
        $this->token = '';
    }

    public function render()
    {
        $items = $this->items();
        $current = $this->phase === 'drill' ? $items->get($this->index) : null;
        $pinned = $this->pinnedModelKey();
        $transcript = [];

        if ($this->phase === 'result' && $this->attemptId > 0) {
            $attempt = Attempt::with('frames')->where('user_id', auth()->id())->find($this->attemptId);
            $transcript = $attempt ? app(GlossTranscript::class)->forAttempt($attempt) : [];
        }

        return view('livewire.learn.module-player', [
            'items' => $items,
            'current' => $current,
            'models' => ModelRegistry::orderByDesc('is_default')->orderBy('key')->get()
                ->map(fn (ModelRegistry $model) => ['key' => $model->key, 'is_default' => $model->is_default])
                ->all(),
            'pinned' => (string) ($pinned ?? ''),
            'transcript' => $transcript,
            'lastResponse' => $this->responses === [] ? null : end($this->responses),
        ])->layout('components.layouts.app', ['title' => 'Reinforce '.$this->module->title.' – JariSign']);
    }
}
