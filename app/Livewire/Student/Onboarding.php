<?php

namespace App\Livewire\Student;

use App\Enums\Role;
use App\Models\GuardianLink;
use App\Models\GuardianProfile;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Onboarding extends Component
{
    public string $level = 'L1';

    public string $guardianName = '';

    public string $guardianPhone = '';

    public string $guardianRelation = '';

    public bool $consent = false;

    public bool $onboarded = false;

    public function mount(): void
    {
        abort_unless(auth()->user()->role === Role::Student, 403);

        $profile = auth()->user()->studentProfile()->firstOrCreate([], ['level' => 'L1']);
        $this->level = $profile->level;
        $this->onboarded = $profile->hasCompletedOnboarding();

        $link = $profile->guardianLinks()->with('guardianProfile')->latest('id')->first();
        if ($link?->guardianProfile) {
            $this->guardianName = $link->guardianProfile->name;
            $this->guardianPhone = (string) $link->guardianProfile->phone;
            $this->guardianRelation = (string) $link->relation;
            $this->consent = $profile->guardian_consent_at !== null;
        }
    }

    public function save(): void
    {
        abort_unless(auth()->user()->role === Role::Student, 403);

        $data = $this->validate([
            'level' => ['required', Rule::in(['L1', 'L2', 'L3', 'L4'])],
            'guardianName' => ['nullable', 'string', 'max:255'],
            'guardianPhone' => ['nullable', 'required_with:guardianName', 'string', 'max:32'],
            'guardianRelation' => ['nullable', 'string', 'max:32'],
            'consent' => ['boolean'],
        ]);

        $user = auth()->user();
        $profile = $user->studentProfile()->firstOrCreate([], ['level' => 'L1']);
        $consentAt = $data['consent'] ? now() : null;

        $baseline = $profile->baseline ?? [];
        $baseline['onboarded_at'] = $baseline['onboarded_at'] ?? now()->toIso8601String();

        $profile->update([
            'level' => $data['level'],
            'baseline' => $baseline,
            'guardian_consent_at' => $consentAt,
        ]);

        if (! empty($data['guardianName'])) {
            $link = $profile->guardianLinks()->with('guardianProfile')->latest('id')->first();
            $guardian = $link?->guardianProfile;

            if ($guardian) {
                $guardian->update(['name' => $data['guardianName'], 'phone' => $data['guardianPhone'] ?? null]);
            } else {
                $guardian = GuardianProfile::create(['name' => $data['guardianName'], 'phone' => $data['guardianPhone'] ?? null]);
            }

            GuardianLink::updateOrCreate(
                ['guardian_profile_id' => $guardian->id, 'student_profile_id' => $profile->id],
                ['relation' => $data['guardianRelation'] ?: null, 'consent_at' => $consentAt],
            );
        }

        $this->onboarded = true;
        session()->flash('status', 'Onboarding saved.');
    }

    public function render()
    {
        return view('livewire.student.onboarding')
            ->layout('components.layouts.app', ['title' => 'Onboarding — BIM Constellation']);
    }
}
