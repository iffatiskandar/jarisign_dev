<?php

use App\Livewire\Admin\Teachers;
use App\Livewire\Learn\ModuleShow;
use App\Livewire\Student\Dashboard;
use App\Livewire\Teach\AnnouncementIndex;
use App\Livewire\Teach\AssignmentIndex;
use App\Livewire\Teach\ClassIndex;
use App\Livewire\Teach\ClassShow;
use App\Livewire\Teach\FeedbackIndex;
use App\Livewire\Teach\ModuleEdit;
use App\Livewire\Teach\ModuleIndex;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/learn/modules/{module}', ModuleShow::class)->name('learn.modules.show');

    Route::get('/teach/classes', ClassIndex::class)->name('teach.classes');
    Route::get('/teach/classes/{class}', ClassShow::class)->name('teach.classes.show');
    Route::get('/teach/modules', ModuleIndex::class)->name('teach.modules');
    Route::get('/teach/modules/{module}/edit', ModuleEdit::class)->name('teach.modules.edit');
    Route::get('/teach/assignments', AssignmentIndex::class)->name('teach.assignments');
    Route::get('/teach/announcements', AnnouncementIndex::class)->name('teach.announcements');
    Route::get('/teach/feedback', FeedbackIndex::class)->name('teach.feedback');

    Route::get('/admin/teachers', Teachers::class)->name('admin.teachers');
});
