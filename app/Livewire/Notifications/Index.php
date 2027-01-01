<?php

namespace App\Livewire\Notifications;

use Livewire\Component;

class Index extends Component
{
    public function markRead(string $id): void
    {
        auth()->user()->notifications()->whereKey($id)->update(['read_at' => now()]);
    }

    public function markAllRead(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
        session()->flash('status', 'All notifications marked read.');
    }

    public function render()
    {
        $user = auth()->user();
        $notifications = $user->notifications()->latest()->limit(50)->get();

        return view('livewire.notifications.index', ['notifications' => $notifications])
            ->layout('components.layouts.app', ['title' => 'Notifications — JariSign']);
    }
}
