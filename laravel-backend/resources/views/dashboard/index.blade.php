@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    <h1 class="page-title">Welcome back, {{ auth()->user()->name }}!</h1>
    <p class="page-subtitle">Here's what's happening in your groups today.</p>

    <div class="stat-grid">
        <div class="stat-card accent-violet">
            <div class="stat-value">{{ $groups->count() }}</div>
            <div class="stat-label">My Groups</div>
        </div>
        <div class="stat-card accent-amber">
            <div class="stat-value">{{ $quizzesDue->count() }}</div>
            <div class="stat-label">Quizzes Due</div>
        </div>
        <div class="stat-card accent-cyan">
            <div class="stat-value">{{ $avgScore ?: 0 }}%</div>
            <div class="stat-label">Avg. Score</div>
        </div>
        <div class="stat-card accent-coral">
            <div class="stat-value">{{ $unreadCount }}</div>
            <div class="stat-label">Unread Messages</div>
        </div>
    </div>

    <div class="two-col">
        <div class="card">
            <div class="card-header"><h2>My Groups</h2></div>
            <div class="card-body">
                @forelse ($groups as $group)
                    <div class="list-row">
                        <div>
                            <div class="list-title">{{ $group->group_name }}</div>
                            <div class="list-meta">{{ $group->topics_count }} topics</div>
                        </div>
                        <span class="badge badge-success">Active</span>
                    </div>
                @empty
                    <p class="empty-state">You haven't joined any groups yet.</p>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2>Upcoming Quizzes</h2></div>
            <div class="card-body">
                @forelse ($upcomingQuizzes as $quiz)
                    <div class="list-row">
                        <div>
                            <div class="list-title">{{ $quiz->title }}</div>
                            <div class="list-meta">{{ $quiz->group->group_name }} · {{ $quiz->scheduled_start->diffForHumans() }}</div>
                        </div>
                        <a href="{{ route('quizzes.attempt', $quiz) }}" class="btn btn-sm btn-primary">Open</a>
                    </div>
                @empty
                    <p class="empty-state">No quizzes scheduled.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="two-col">
        <div class="card">
            <div class="card-header"><h2>Recent Activity</h2></div>
            <div class="card-body">
                @forelse ($recentActivity as $item)
                    <div class="activity-row">
                        <span class="activity-dot"></span>
                        <div>
                            <div>{{ $item->message }}</div>
                            <div class="list-meta">{{ $item->created_at->diffForHumans() }}</div>
                        </div>
                    </div>
                @empty
                    <p class="empty-state">Nothing yet — go post in a discussion!</p>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2>Recommended For You</h2></div>
            <div class="card-body">
                @forelse ($recommendations as $topic)
                    <a href="{{ route('discussions.show', $topic) }}" class="list-row list-row-link">
                        <div>
                            <div class="list-title">{{ $topic->title }}</div>
                            <div class="list-meta">{{ $topic->category ?? 'Uncategorised' }}</div>
                        </div>
                        <span>→</span>
                    </a>
                @empty
                    <p class="empty-state">Post a few times and we'll start recommending topics.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
