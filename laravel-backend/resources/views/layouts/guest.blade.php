<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Smart Discussion Forum')</title>
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
</head>
<body class="auth-body">
    <div class="auth-shell">
        <div class="auth-brand-panel">
            <div class="brand-mark">
                <span class="brand-icon">💬</span>
                <div>
                    <div class="brand-title">SMART</div>
                    <div class="brand-subtitle">DISCUSSION FORUM</div>
                </div>
            </div>
            <p class="brand-tagline">Share. Learn. Grow Together.</p>
            <ul class="brand-points">
                <li>Real-time discussions with topic filtering &amp; PDF export</li>
                <li>Timed quizzes with automatic grading &amp; class reports</li>
                <li>ML-powered topic recommendations</li>
                <li>Offline-capable desktop client with auto-sync</li>
            </ul>
        </div>
        <div class="auth-form-panel">
            @if (session('toast'))
                <div class="toast toast-{{ session('toast')['type'] }}">{{ session('toast')['message'] }}</div>
            @endif
            @yield('content')
        </div>
    </div>
</body>
</html>
