<?php

namespace App\Livewire\Profile;

use App\Enums\Role;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Edit extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $school = '';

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

    public function render()
    {
        return view('livewire.profile.edit')
            ->layout('components.layouts.app', ['title' => 'Edit profile — JariSign']);
    }
}
