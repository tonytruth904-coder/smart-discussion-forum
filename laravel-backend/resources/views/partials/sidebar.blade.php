@php $user = auth()->user(); @endphp
<aside class="app-sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <span class="brand-icon">💬</span>
        <div>
            <div class="brand-title-sm">SMART</div>
            <div class="brand-subtitle-sm">DISCUSSION FORUM</div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <span class="nav-icon">🏠</span> Dashboard
        </a>
        <a href="{{ route('discussions.index') }}" class="nav-item {{ request()->routeIs('discussions.*') ? 'active' : '' }}">
            <span class="nav-icon">💬</span> Discussions
        </a>
        <a href="{{ route('courses.index') }}" class="nav-item {{ request()->routeIs('courses.*') ? 'active' : '' }}">
            <span class="nav-icon">🎓</span> Courses
        </a>
        <a href="{{ route('quizzes.index') }}" class="nav-item {{ request()->routeIs('quizzes.*') ? 'active' : '' }}">
            <span class="nav-icon">📝</span> Quizzes
        </a>
        <a href="{{ route('analytics.index') }}" class="nav-item {{ request()->routeIs('analytics.*') ? 'active' : '' }}">
            <span class="nav-icon">📊</span> Analytics
        </a>
        @if ($user->isAdmin())
            <a href="{{ route('members.index') }}" class="nav-item {{ request()->routeIs('members.*') ? 'active' : '' }}">
                <span class="nav-icon">👥</span> Members
            </a>
        @endif
        @if ($user->isLecturer() || $user->isAdmin())
            <a href="{{ route('quizzes.create') }}" class="nav-item {{ request()->routeIs('quizzes.create') ? 'active' : '' }}">
                <span class="nav-icon">➕</span> Create Quiz
            </a>
        @endif
    </nav>

    <div class="sidebar-footer">
        <div class="sync-indicator" id="syncIndicator" data-online="1">
            <span class="dot"></span> <span class="sync-label">Online</span>
        </div>
    </div>
</aside>
