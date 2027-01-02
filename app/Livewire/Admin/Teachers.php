<?php

namespace App\Livewire\Admin;

use App\Models\TeacherProfile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class Teachers extends Component
{
    public ?int $editingId = null;

    public string $editName = '';

    public string $editEmail = '';

    public string $editPhone = '';

    public string $editSchool = '';

    public string $editPassword = '';

    public string $editPassword_confirmation = '';

    public function mount(): void
    {
        Gate::authorize('manage-users');
    }

    public function edit(int $profileId): void
    {
        Gate::authorize('manage-users');

        $profile = TeacherProfile::with('user')->findOrFail($profileId);
        $this->editingId = $profile->id;
        $this->editName = (string) $profile->user?->name;
        $this->editEmail = (string) $profile->user?->email;
        $this->editPhone = (string) $profile->user?->phone;
        $this->editSchool = (string) $profile->school;
        $this->reset('editPassword', 'editPassword_confirmation');
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'editName', 'editEmail', 'editPhone', 'editSchool', 'editPassword', 'editPassword_confirmation');
    }

    public function saveEdit(): void
    {
        Gate::authorize('manage-users');

        $profile = TeacherProfile::with('user')->findOrFail($this->editingId);

        $data = $this->validate([
            'editName' => ['required', 'string', 'max:255'],
            'editEmail' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($profile->user_id)],
            'editPhone' => ['nullable', 'string', 'max:32'],
            'editSchool' => ['nullable', 'string', 'max:255'],
            'editPassword' => ['nullable', 'string', Password::default(), 'confirmed'],
        ]);

        $profile->user->update([
            'name' => $data['editName'],
            'email' => $data['editEmail'],
            'phone' => $data['editPhone'] ?: null,
            ...(filled($data['editPassword'] ?? null) ? ['password' => $data['editPassword']] : []),
        ]);
        $profile->update(['school' => $data['editSchool'] ?: null]);

        $this->cancelEdit();
        session()->flash('status', 'Teacher profile saved.');
    }

    public function verify(int $profileId): void
    {
        Gate::authorize('manage-users');

        $profile = TeacherProfile::findOrFail($profileId);
        $profile->update([
            'verified_at' => now(),
            'verified_by' => auth()->id(),
        ]);

        session()->flash('status', 'Teacher verified.');
    }

    public function unverify(int $profileId): void
    {
        Gate::authorize('manage-users');

        $profile = TeacherProfile::findOrFail($profileId);
        $profile->update([
            'verified_at' => null,
            'verified_by' => null,
        ]);

        session()->flash('status', 'Teacher verification revoked.');
    }

    public function render()
    {
        return view('livewire.admin.teachers', [
            'profiles' => TeacherProfile::with('user')->orderBy('id')->get(),
        ])->layout('components.layouts.app', ['title' => 'Teachers — JariSign']);
    }
}
