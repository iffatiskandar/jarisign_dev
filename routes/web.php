<?php

use App\Http\Controllers\Api\ModelController;
use App\Http\Controllers\Assets\ModelFileController;
use App\Http\Controllers\Assets\SignAssetController;
use App\Http\Controllers\Teach\ClassExportController;
use App\Http\Controllers\Telegram\TelegramWebhookController;
use App\Livewire\Admin\Teachers;
use App\Livewire\Debug\Panel as DebugPanel;
use App\Livewire\Learn\ModulePlayer;
use App\Livewire\Learn\ModuleShow;
use App\Livewire\Learn\SignLibrary;
use App\Livewire\Messages\Index as MessagesIndex;
use App\Livewire\Notifications\Index as NotificationsIndex;
use App\Livewire\Student\Announcements as StudentAnnouncements;
use App\Livewire\Student\Dashboard;
use App\Livewire\Student\Metrics as StudentMetrics;
use App\Livewire\Student\Onboarding;
use App\Livewire\Student\StudentFeedback;
use App\Livewire\Teach\AnnouncementIndex;
use App\Livewire\Teach\AnnouncementShow;
use App\Livewire\Teach\AssignmentIndex;
use App\Livewire\Teach\AssignmentShow;
use App\Livewire\Teach\ClassIndex;
use App\Livewire\Teach\ClassMetrics;
use App\Livewire\Teach\ClassShow;
use App\Livewire\Teach\FeedbackIndex;
use App\Livewire\Teach\FeedbackShow;
use App\Livewire\Teach\ModuleEdit;
use App\Livewire\Teach\ModuleIndex;
use App\Livewire\Teach\StudentIndex;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::get('/library', SignLibrary::class)->name('library.index');

// Short-lived signed URLs for private sign assets and model artifacts.
Route::get('/assets/signs/{signAsset}', SignAssetController::class)->middleware('signed')->name('assets.show');
Route::get('/models/{modelRegistry}/file', ModelFileController::class)->middleware('signed')->name('models.file');

// Telegram webhook; CSRF is excluded in bootstrap/app.php and the secret is checked in the controller.
Route::post('/webhooks/telegram/{secret}', TelegramWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('webhooks.telegram');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/notifications', NotificationsIndex::class)->name('notifications.index');
    Route::get('/messages', MessagesIndex::class)->name('messages.index');
    Route::get('/learn/onboarding', Onboarding::class)->name('learn.onboarding');
    Route::get('/learn/announcements', StudentAnnouncements::class)->name('learn.announcements');
    Route::get('/learn/feedback', StudentFeedback::class)->name('learn.feedback');
    Route::get('/learn/metrics', StudentMetrics::class)->name('learn.metrics');
    Route::get('/learn/modules/{module}', ModuleShow::class)->name('learn.modules.show');
    Route::get('/learn/modules/{module}/play', ModulePlayer::class)->name('learn.modules.play');
    // Web-session model registry used by the in-browser ORT client.
    Route::get('/learn/models', [ModelController::class, 'index'])->name('learn.models');

    Route::get('/teach/classes', ClassIndex::class)->name('teach.classes');
    Route::get('/teach/students', StudentIndex::class)->name('teach.students');
    Route::get('/teach/classes/{class}', ClassShow::class)->name('teach.classes.show');
    Route::get('/teach/classes/{class}/metrics', ClassMetrics::class)->name('teach.classes.metrics');
    Route::get('/teach/classes/{class}/export/{format}', ClassExportController::class)
        ->whereIn('format', ['csv', 'json'])
        ->name('teach.classes.export');
    Route::get('/teach/modules', ModuleIndex::class)->name('teach.modules');
    Route::get('/teach/modules/{module}/edit', ModuleEdit::class)->name('teach.modules.edit');
    Route::get('/teach/assignments', AssignmentIndex::class)->name('teach.assignments');
    Route::get('/teach/assignments/{assignment}', AssignmentShow::class)->name('teach.assignments.show');
    Route::get('/teach/announcements', AnnouncementIndex::class)->name('teach.announcements');
    Route::get('/teach/announcements/{announcement}', AnnouncementShow::class)->name('teach.announcements.show');
    Route::get('/teach/feedback', FeedbackIndex::class)->name('teach.feedback');
    Route::get('/teach/feedback/{feedback}', FeedbackShow::class)->name('teach.feedback.show');
    Route::get('/teach/debug', DebugPanel::class)->name('teach.debug');

    Route::get('/admin/teachers', Teachers::class)->name('admin.teachers');
});
