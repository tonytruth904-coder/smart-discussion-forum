@extends('layouts.app')
@section('title', 'Quizzes')
@section('content')
    <div class="page-header-row">
        <div>
            <h1 class="page-title">Quizzes</h1>
            <p class="page-subtitle">Timed assessments across your groups.</p>
        </div>
        @if (auth()->user()->isLecturer() || auth()->user()->isAdmin())
            <a href="{{ route('quizzes.create') }}" class="btn btn-primary">+ Create Quiz</a>
        @endif
    </div>

    <div class="card-grid">
        @forelse ($quizzes as $quiz)
            @php $mine = $quiz->attempts->firstWhere('user_id', auth()->id()); @endphp
            <div class="card quiz-card">
                <div class="card-body">
                    <div class="field-row-between">
                        <h3>{{ $quiz->title }}</h3>
                        <span class="badge badge-{{ $quiz->status === 'ANNOUNCED' ? 'warning' : ($quiz->status === 'ACTIVE' ? 'success' : 'muted') }}">{{ $quiz->status }}</span>
                    </div>
                    <p class="list-meta">{{ $quiz->group->group_name }} · {{ $quiz->time_limit_minutes }} min · {{ $quiz->total_marks }} marks</p>
                    <p class="list-meta">Starts {{ $quiz->scheduled_start->format('d M Y, H:i') }}</p>

                    @if (auth()->user()->isLecturer() || auth()->user()->isAdmin())
                        <div class="field-row-between" style="margin-top:.75rem;">
                            @if ($quiz->status === 'DRAFT')
                                <form method="POST" action="{{ route('quizzes.publish', $quiz) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-primary">Publish</button>
                                </form>
                            @endif
                            <a href="{{ route('quizzes.report', $quiz) }}" class="btn btn-sm btn-ghost">Report</a>
                        </div>
                    @elseif ($mine && $mine->submitted_at)
                        <a href="{{ route('quizzes.results', $mine) }}" class="btn btn-sm btn-ghost" style="margin-top:.75rem;">View Result</a>
                    @elseif ($quiz->status !== 'DRAFT')
                        <a href="{{ route('quizzes.attempt', $quiz) }}" class="btn btn-sm btn-primary" style="margin-top:.75rem;">Attempt Quiz</a>
                    @endif
                </div>
            </div>
        @empty
            <p class="empty-state">No quizzes yet.</p>
        @endforelse
    </div>
@endsection
