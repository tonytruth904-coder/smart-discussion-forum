<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · Smart Discussion Forum</title>
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
</head>
<body class="app-body">
    <div class="app-shell">
        @include('partials.sidebar')
        <div class="app-main">
            <header class="app-topbar">
                <button class="hamburger" id="sidebarToggle">☰</button>
                <div class="topbar-search">
                    <form action="{{ route('discussions.index') }}" method="GET">
                        <input type="text" name="search" placeholder="Search discussions..." value="{{ request('search') }}">
                    </form>
                </div>
                <div class="topbar-actions">
                    <span class="role-badge role-{{ auth()->user()->role }}">{{ ucfirst(auth()->user()->role) }}</span>
                    <span class="user-chip">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-ghost btn-sm" type="submit">Logout</button>
                    </form>
                </div>
            </header>

            @if (session('toast'))
                <div class="toast toast-{{ session('toast')['type'] }}" id="pageToast">{{ session('toast')['message'] }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-error">
                    <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <main class="app-content">
                @yield('content')
            </main>
        </div>
    </div>
    <script src="{{ asset('js/app.js') }}"></script>
    @yield('scripts')
</body>
</html>
