@extends('layouts.app')
@section('title', 'Quiz Submitted')
@section('content')
    <div class="card result-card">
        <div class="card-body" style="text-align:center;">
            <div class="result-badge">✓</div>
            <h2>Quiz Submitted!</h2>
            <p class="list-meta">{{ $attempt->quiz->title }} · {{ $attempt->quiz->group->group_name }}</p>
            <div class="result-score">{{ $attempt->score }} / {{ $attempt->quiz->total_marks }}</div>
            @if ($attempt->auto_submitted)
                <p class="badge badge-warning">Auto-submitted on time expiry</p>
            @endif
            <div class="field-row-between" style="margin-top:1.5rem; justify-content:center; gap:1rem;">
                <a href="{{ route('quizzes.index') }}" class="btn btn-ghost">Back to Quizzes</a>
                <a href="{{ route('dashboard') }}" class="btn btn-primary">Go to Dashboard</a>
            </div>
        </div>
    </div>
@endsection
