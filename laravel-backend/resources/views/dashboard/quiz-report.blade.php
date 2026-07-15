@extends('layouts.app')
@section('title', 'Quiz Report')
@section('content')
    <h1 class="page-title">{{ $quiz->title }} — Class Report</h1>

    <div class="stat-grid">
        <div class="stat-card accent-cyan"><div class="stat-value">{{ $report['average'] }}</div><div class="stat-label">Average</div></div>
        <div class="stat-card accent-violet"><div class="stat-value">{{ $report['highest'] }}</div><div class="stat-label">Highest</div></div>
        <div class="stat-card accent-coral"><div class="stat-value">{{ $report['lowest'] }}</div><div class="stat-label">Lowest</div></div>
    </div>

    <div class="card">
        <div class="card-body">
            <table class="data-table">
                <thead><tr><th>Student</th><th>Score</th><th>Auto-submitted</th></tr></thead>
                <tbody>
                @forelse ($report['per_student'] as $row)
                    <tr>
                        <td>{{ $row['user'] }}</td>
                        <td>{{ $row['score'] }} / {{ $row['total'] }}</td>
                        <td>{{ $row['auto_submitted'] ? 'Yes' : 'No' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty-state">No submissions yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
