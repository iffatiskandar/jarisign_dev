<?php

namespace App\Livewire\Teach;

use App\Models\Feedback;
use App\Notifications\FeedbackReplied;
use App\Services\Telegram\TelegramClient;
use Livewire\Component;

class FeedbackIndex extends Component
{
    public array $replies = [];

    public ?int $replyingId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Feedback::class);
    }

    public function resolve(int $id): void
    {
        $feedback = Feedback::findOrFail($id);
        $this->authorize('update', $feedback);
        $feedback->update(['status' => 'resolved']);

        session()->flash('status', 'Feedback marked resolved.');
    }

    public function reopen(int $id): void
    {
        $feedback = Feedback::findOrFail($id);
        $this->authorize('update', $feedback);
        $feedback->update(['status' => 'open']);

        session()->flash('status', 'Feedback reopened.');
    }

    public function openReply(int $id): void
    {
        $feedback = Feedback::findOrFail($id);
        $this->authorize('update', $feedback);

        $this->resetErrorBag("replies.{$id}");
        $this->replyingId = $id;
    }

    public function closeReply(): void
    {
        $this->replyingId = null;
    }

    public function reply(int $id): void
    {
        $feedback = Feedback::findOrFail($id);
        $this->authorize('update', $feedback);

        $body = trim((string) ($this->replies[$id] ?? ''));
        if ($body === '') {
            $this->addError("replies.{$id}", 'Write a reply first.');

            return;
        }
        if (mb_strlen($body) > 2000) {
            $this->addError("replies.{$id}", 'Reply must be 2000 characters or fewer.');

            return;
        }

        $feedback->update([
            'reply' => $body,
            'replied_by' => auth()->id(),
            'replied_at' => now(),
            'status' => 'resolved',
        ]);

        $feedback->author?->notify(new FeedbackReplied($feedback));
        app(TelegramClient::class)->sendFeedbackReply($feedback);

        unset($this->replies[$id]);
        $this->resetErrorBag("replies.{$id}");
        $this->replyingId = null;
        session()->flash('status', 'Reply sent.');
    }

    public function delete(int $id): void
    {
        $feedback = Feedback::findOrFail($id);
        $this->authorize('delete', $feedback);
        $feedback->delete();

        session()->flash('status', 'Feedback deleted.');
    }

    public function render()
    {
        $user = auth()->user();

        $feedback = Feedback::with(['author', 'module'])
            ->latest('id')
            ->get()
            ->filter(fn (Feedback $item) => $user->can('view', $item))
            ->values();

        return view('livewire.teach.feedback-index', [
            'feedback' => $feedback,
            'replyingFeedback' => $this->replyingId ? $feedback->firstWhere('id', $this->replyingId) : null,
        ])
            ->layout('components.layouts.app', ['title' => 'Feedback — JariSign']);
    }
}
