<?php

namespace App\Livewire\Admin;

use App\Models\TeacherProfile;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Teachers extends Component
{
    public function mount(): void
    {
        Gate::authorize('manage-users');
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
        ])->layout('components.layouts.app', ['title' => 'Teachers — BIM Constellation']);
    }
}
