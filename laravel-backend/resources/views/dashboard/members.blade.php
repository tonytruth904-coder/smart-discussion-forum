@extends('layouts.app')
@section('title', 'Members')
@section('content')
    <div class="page-header-row">
        <div>
            <h1 class="page-title">Members</h1>
            <p class="page-subtitle">Ranked by engagement score — issue warnings, blacklist, or reinstate accounts.</p>
        </div>
        <form method="POST" action="{{ route('members.sweep') }}">
            @csrf
            <button class="btn btn-ghost">Run Inactivity Sweep</button>
        </form>
    </div>

    <div class="stat-grid" style="grid-template-columns:repeat(3,1fr);">
        <div class="stat-card accent-violet"><div class="stat-value">{{ $members->count() }}</div><div class="stat-label">Total Members</div></div>
        <div class="stat-card accent-coral"><div class="stat-value">{{ $dormantCount }}</div><div class="stat-label">Dormant (14+ days inactive)</div></div>
        <div class="stat-card accent-cyan"><div class="stat-value">{{ $members->where('account_status','BLACKLISTED')->count() }}</div><div class="stat-label">Blacklisted</div></div>
    </div>

    <div class="card">
        <div class="card-body">
            <table class="data-table">
                <thead><tr><th>Name</th><th>Role</th><th>Status</th><th>Engagement</th><th>Score</th><th>Warnings</th><th>Posts</th><th>Quizzes</th><th>Actions</th></tr></thead>
                <tbody>
                @foreach ($members as $m)
                    <tr>
                        <td>{{ $m->name }} <div class="list-meta">{{ $m->email }}</div></td>
                        <td>{{ ucfirst($m->role) }}</td>
                        <td><span class="badge badge-{{ $m->account_status === 'ACTIVE' ? 'success' : ($m->account_status === 'BLACKLISTED' ? 'danger' : 'muted') }}">{{ $m->account_status }}</span></td>
                        <td>
                            @if ($mostActiveIds->contains($m->id))
                                <span class="badge badge-success">🔥 Most Active</span>
                            @elseif ($m->engagement_label === 'dormant')
                                <span class="badge badge-warning">💤 Dormant</span>
                            @else
                                <span class="badge badge-muted">Active</span>
                            @endif
                        </td>
                        <td><strong>{{ $m->participation_score }}</strong></td>
                        <td>{{ $m->warnings_issued }} / {{ config('app.forum.warning_threshold') }}</td>
                        <td>{{ $m->posts_count }}</td>
                        <td>{{ $m->completed_quizzes }}</td>
                        <td class="table-actions">
                            <form method="POST" action="{{ route('members.warn', $m) }}">
                                @csrf
                                <button class="btn btn-xs">Warn</button>
                            </form>
                            @if ($m->account_status === 'BLACKLISTED')
                                <form method="POST" action="{{ route('members.reinstate', $m) }}">
                                    @csrf
                                    <button class="btn btn-xs btn-success">Reinstate</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('members.blacklist', $m) }}" onsubmit="return promptReason(this)">
                                    @csrf
                                    <input type="hidden" name="reason" value="">
                                    <button class="btn btn-xs btn-danger">Blacklist</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
@section('scripts')
<script>
function promptReason(form) {
    const reason = prompt('Reason for blacklisting this member:');
    if (!reason) return false;
    form.querySelector('input[name="reason"]').value = reason;
    return true;
}
</script>
@endsection
