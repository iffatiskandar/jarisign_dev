@php
    $user = auth()->user();
    $isStudent = $user->role === \App\Enums\Role::Student;
    $isTeacher = $user->role === \App\Enums\Role::Teacher;
    $isAdmin = $user->isAdmin();
@endphp

<nav aria-label="Main" class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
    <div class="space-y-1">
        <a href="{{ route('dashboard') }}" class="sidebar-link" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
        <a href="{{ route('library.index') }}" class="sidebar-link" @if (request()->routeIs('library.*')) aria-current="page" @endif>Library</a>
    </div>

    @if ($isStudent)
        <div class="space-y-1">
            <p class="nav-heading">Learn</p>
            <a href="{{ route('learn.announcements') }}" class="sidebar-link" @if (request()->routeIs('learn.announcements')) aria-current="page" @endif>Announcements</a>
            <a href="{{ route('learn.feedback') }}" class="sidebar-link" @if (request()->routeIs('learn.feedback')) aria-current="page" @endif>Feedback</a>
            <a href="{{ route('learn.metrics') }}" class="sidebar-link" @if (request()->routeIs('learn.metrics')) aria-current="page" @endif>Metrics</a>
            <a href="{{ route('messages.index') }}" class="sidebar-link" @if (request()->routeIs('messages.*')) aria-current="page" @endif>Messages</a>
            <a href="{{ route('notifications.index') }}" class="sidebar-link" @if (request()->routeIs('notifications.*')) aria-current="page" @endif>Notifications</a>
        </div>

        <livewire:student.join-class-button />
    @else
        <div class="space-y-1">
            <p class="nav-heading">Inbox</p>
            @if ($user->role !== \App\Enums\Role::Parent)
                <a href="{{ route('messages.index') }}" class="sidebar-link" @if (request()->routeIs('messages.*')) aria-current="page" @endif>Messages</a>
            @endif
            <a href="{{ route('notifications.index') }}" class="sidebar-link" @if (request()->routeIs('notifications.*')) aria-current="page" @endif>Notifications</a>
        </div>

        @if ($isAdmin)
            <div class="space-y-1">
                <p class="nav-heading">Admin</p>
                <a href="{{ route('admin.teachers') }}" class="sidebar-link" @if (request()->routeIs('admin.teachers')) aria-current="page" @endif>Teachers</a>
                <a href="{{ route('teach.classes') }}" class="sidebar-link" @if (request()->routeIs('teach.classes*')) aria-current="page" @endif>Classes</a>
                <a href="{{ route('teach.students') }}" class="sidebar-link" @if (request()->routeIs('teach.students')) aria-current="page" @endif>Students</a>
                <a href="{{ route('teach.modules') }}" class="sidebar-link" @if (request()->routeIs('teach.modules*')) aria-current="page" @endif>Modules</a>
                <a href="{{ route('teach.assignments') }}" class="sidebar-link" @if (request()->routeIs('teach.assignments*')) aria-current="page" @endif>Assignments</a>
                <a href="{{ route('teach.announcements') }}" class="sidebar-link" @if (request()->routeIs('teach.announcements*')) aria-current="page" @endif>Announcements</a>
                <a href="{{ route('teach.feedback') }}" class="sidebar-link" @if (request()->routeIs('teach.feedback*')) aria-current="page" @endif>Feedback</a>
                <a href="{{ route('teach.debug') }}" class="sidebar-link" @if (request()->routeIs('teach.debug')) aria-current="page" @endif>Debug</a>
            </div>
        @elseif ($isTeacher)
            <div class="space-y-1">
                <p class="nav-heading">Teach</p>
                <a href="{{ route('teach.classes') }}" class="sidebar-link" @if (request()->routeIs('teach.classes*')) aria-current="page" @endif>Classes</a>
                <a href="{{ route('teach.students') }}" class="sidebar-link" @if (request()->routeIs('teach.students')) aria-current="page" @endif>Students</a>
                <a href="{{ route('teach.modules') }}" class="sidebar-link" @if (request()->routeIs('teach.modules*')) aria-current="page" @endif>Modules</a>
                <a href="{{ route('teach.assignments') }}" class="sidebar-link" @if (request()->routeIs('teach.assignments*')) aria-current="page" @endif>Assignments</a>
                <a href="{{ route('teach.announcements') }}" class="sidebar-link" @if (request()->routeIs('teach.announcements*')) aria-current="page" @endif>Announcements</a>
                <a href="{{ route('teach.feedback') }}" class="sidebar-link" @if (request()->routeIs('teach.feedback*')) aria-current="page" @endif>Feedback</a>
                <a href="{{ route('teach.debug') }}" class="sidebar-link" @if (request()->routeIs('teach.debug')) aria-current="page" @endif>Debug</a>
            </div>
        @endif
    @endif
</nav>
