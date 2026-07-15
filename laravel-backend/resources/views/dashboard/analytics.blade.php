@extends('layouts.app')
@section('title', 'Analytics')
@section('content')
    <h1 class="page-title">Analytics</h1>
    <p class="page-subtitle">Per-group participation statistics and content recommendations.</p>

    <div class="card-grid">
        @foreach ($groups as $group)
            @php $s = $stats[$group->id]; @endphp
            <div class="card">
                <div class="card-body">
                    <h3>{{ $group->group_name }}</h3>
                    <div class="mini-stat-row">
                        <div><div class="stat-value-sm">{{ $s['total_posts'] }}</div><div class="list-meta">Posts</div></div>
                        <div><div class="stat-value-sm">{{ $s['active_members'] }}</div><div class="list-meta">Active (7d)</div></div>
                        <div><div class="stat-value-sm">{{ $s['quiz_participation_rate'] }}%</div><div class="list-meta">Quiz Participation</div></div>
                    </div>
                    <div class="bar-chart">
                        @foreach ($s['top_contributors'] as $tc)
                            <div class="bar-row">
                                <span class="bar-label">{{ $tc->author->name }}</span>
                                <div class="bar-track"><div class="bar-fill" style="width: {{ min(100, $tc->posts_count * 12) }}%"></div></div>
                                <span class="bar-value">{{ $tc->posts_count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header"><h2>Recommended Topics</h2></div>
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
                <p class="empty-state">No recommendations yet.</p>
            @endforelse
        </div>
    </div>
@endsection
