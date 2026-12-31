@php
    $user = auth()->user();
    $isStudent = $user->role === \App\Enums\Role::Student;
    $isTeacher = $user->role === \App\Enums\Role::Teacher;
    $isAdmin = $user->isAdmin();
@endphp

<nav aria-label="Main" class="app-nav flex-1 space-y-6 overflow-y-auto py-5">
    <div class="space-y-1">
        <a href="{{ route('dashboard') }}" class="sidebar-link" aria-label="Dashboard" title="Dashboard" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
            <x-nav-icon name="home" />
            <span class="sidebar-label">Dashboard</span>
        </a>
        <a href="{{ route('library.index') }}" class="sidebar-link" aria-label="Library" title="Library" @if (request()->routeIs('library.*')) aria-current="page" @endif>
            <x-nav-icon name="library" />
            <span class="sidebar-label">Library</span>
        </a>
    </div>

    @if ($isStudent)
        <div class="space-y-1">
            <p class="nav-heading">Learn</p>
            <a href="{{ route('learn.feedback') }}" class="sidebar-link" aria-label="Feedback" title="Feedback" @if (request()->routeIs('learn.feedback')) aria-current="page" @endif>
                <x-nav-icon name="feedback" />
                <span class="sidebar-label">Feedback</span>
            </a>
            <a href="{{ route('learn.metrics') }}" class="sidebar-link" aria-label="Metrics" title="Metrics" @if (request()->routeIs('learn.metrics')) aria-current="page" @endif>
                <x-nav-icon name="metrics" />
                <span class="sidebar-label">Metrics</span>
            </a>
            <a href="{{ route('messages.index') }}" class="sidebar-link" aria-label="Messages" title="Messages" @if (request()->routeIs('messages.*')) aria-current="page" @endif>
                <x-nav-icon name="messages" />
                <span class="sidebar-label">Messages</span>
            </a>
            <a href="{{ route('notifications.index') }}" class="sidebar-link" aria-label="Notifications" title="Notifications" @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                <x-nav-icon name="notifications" />
                <span class="sidebar-label">Notifications</span>
            </a>
        </div>
    @else
        <div class="space-y-1">
            <p class="nav-heading">Inbox</p>
            @if ($user->role !== \App\Enums\Role::Parent)
                <a href="{{ route('messages.index') }}" class="sidebar-link" aria-label="Messages" title="Messages" @if (request()->routeIs('messages.*')) aria-current="page" @endif>
                    <x-nav-icon name="messages" />
                    <span class="sidebar-label">Messages</span>
                </a>
            @endif
            <a href="{{ route('notifications.index') }}" class="sidebar-link" aria-label="Notifications" title="Notifications" @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                <x-nav-icon name="notifications" />
                <span class="sidebar-label">Notifications</span>
            </a>
        </div>

        @if ($isAdmin)
            <div class="space-y-1">
                <p class="nav-heading">Admin</p>
                <a href="{{ route('admin.teachers') }}" class="sidebar-link" aria-label="Teachers" title="Teachers" @if (request()->routeIs('admin.teachers')) aria-current="page" @endif>
                    <x-nav-icon name="teachers" />
                    <span class="sidebar-label">Teachers</span>
                </a>
                <a href="{{ route('teach.classes') }}" class="sidebar-link" aria-label="Classes" title="Classes" @if (request()->routeIs('teach.classes*')) aria-current="page" @endif>
                    <x-nav-icon name="classes" />
                    <span class="sidebar-label">Classes</span>
                </a>
                <a href="{{ route('teach.students') }}" class="sidebar-link" aria-label="Students" title="Students" @if (request()->routeIs('teach.students')) aria-current="page" @endif>
                    <x-nav-icon name="students" />
                    <span class="sidebar-label">Students</span>
                </a>
                <a href="{{ route('teach.modules') }}" class="sidebar-link" aria-label="Modules" title="Modules" @if (request()->routeIs('teach.modules*')) aria-current="page" @endif>
                    <x-nav-icon name="modules" />
                    <span class="sidebar-label">Modules</span>
                </a>
                <a href="{{ route('teach.assignments') }}" class="sidebar-link" aria-label="Assignments" title="Assignments" @if (request()->routeIs('teach.assignments*')) aria-current="page" @endif>
                    <x-nav-icon name="assignments" />
                    <span class="sidebar-label">Assignments</span>
                </a>
                <a href="{{ route('teach.feedback') }}" class="sidebar-link" aria-label="Feedback" title="Feedback" @if (request()->routeIs('teach.feedback*')) aria-current="page" @endif>
                    <x-nav-icon name="feedback" />
                    <span class="sidebar-label">Feedback</span>
                </a>
                <a href="{{ route('teach.debug') }}" class="sidebar-link" aria-label="Debug" title="Debug" @if (request()->routeIs('teach.debug')) aria-current="page" @endif>
                    <x-nav-icon name="debug" />
                    <span class="sidebar-label">Debug</span>
                </a>
            </div>
        @elseif ($isTeacher)
            <div class="space-y-1">
                <p class="nav-heading">Teach</p>
                <a href="{{ route('teach.classes') }}" class="sidebar-link" aria-label="Classes" title="Classes" @if (request()->routeIs('teach.classes*')) aria-current="page" @endif>
                    <x-nav-icon name="classes" />
                    <span class="sidebar-label">Classes</span>
                </a>
                <a href="{{ route('teach.students') }}" class="sidebar-link" aria-label="Students" title="Students" @if (request()->routeIs('teach.students')) aria-current="page" @endif>
                    <x-nav-icon name="students" />
                    <span class="sidebar-label">Students</span>
                </a>
                <a href="{{ route('teach.modules') }}" class="sidebar-link" aria-label="Modules" title="Modules" @if (request()->routeIs('teach.modules*')) aria-current="page" @endif>
                    <x-nav-icon name="modules" />
                    <span class="sidebar-label">Modules</span>
                </a>
                <a href="{{ route('teach.assignments') }}" class="sidebar-link" aria-label="Assignments" title="Assignments" @if (request()->routeIs('teach.assignments*')) aria-current="page" @endif>
                    <x-nav-icon name="assignments" />
                    <span class="sidebar-label">Assignments</span>
                </a>
                <a href="{{ route('teach.feedback') }}" class="sidebar-link" aria-label="Feedback" title="Feedback" @if (request()->routeIs('teach.feedback*')) aria-current="page" @endif>
                    <x-nav-icon name="feedback" />
                    <span class="sidebar-label">Feedback</span>
                </a>
                <a href="{{ route('teach.debug') }}" class="sidebar-link" aria-label="Debug" title="Debug" @if (request()->routeIs('teach.debug')) aria-current="page" @endif>
                    <x-nav-icon name="debug" />
                    <span class="sidebar-label">Debug</span>
                </a>
            </div>
        @endif
    @endif
</nav>
