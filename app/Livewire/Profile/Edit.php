<?php

namespace App\Livewire\Profile;

use App\Enums\Role;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class Edit extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $school = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $showPasswordForm = false;

    public function mount(): void
    {
        $user = auth()->user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = (string) $user->phone;
        $this->school = (string) ($user->teacherProfile?->school ?? '');
    }

    public function save(): void
    {
        $user = auth()->user();

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:32'],
            'school' => ['nullable', 'string', 'max:255'],
        ]);

        $emailChanged = $data['email'] !== $user->email;

        $user->forceFill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?: null,
        ]);
        if ($emailChanged && $user instanceof MustVerifyEmail) {
            $user->email_verified_at = null;
        }
        $user->save();

        if ($emailChanged && $user instanceof MustVerifyEmail) {
            $user->sendEmailVerificationNotification();
        }

        if ($user->role === Role::Teacher) {
            $user->teacherProfile()->updateOrCreate([], ['school' => $data['school'] ?: null]);
        }

        session()->flash('status', 'Profile saved.');
    }

    public function openPasswordForm(): void
    {
        $this->reset('current_password', 'password', 'password_confirmation');
        $this->resetValidation(['current_password', 'password']);
        $this->showPasswordForm = true;
    }

    public function closePasswordForm(): void
    {
        $this->reset('current_password', 'password', 'password_confirmation');
        $this->resetValidation(['current_password', 'password']);
        $this->showPasswordForm = false;
    }

    public function updatePassword(): void
    {
        $user = auth()->user();

        $data = $this->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ], [
            'current_password.current_password' => 'The provided password does not match your current password.',
        ]);

        $user->forceFill(['password' => $data['password']])->save();

        $this->reset('current_password', 'password', 'password_confirmation');
        $this->showPasswordForm = false;
        session()->flash('status', 'Password updated.');
    }

    public function render()
    {
        return view('livewire.profile.edit')
            ->layout('components.layouts.app', ['title' => 'Edit profile — JariSign']);
    }
}
