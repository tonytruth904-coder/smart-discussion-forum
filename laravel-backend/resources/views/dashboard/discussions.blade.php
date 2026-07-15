@extends('layouts.app')
@section('title', 'Discussions')
@section('content')
    <div class="page-header-row">
        <div>
            <h1 class="page-title">Discussions</h1>
            <p class="page-subtitle">Browse, search, and start new topics across your groups.</p>
        </div>
        <button class="btn btn-primary" onclick="document.getElementById('newTopicModal').classList.add('open')">+ New Topic</button>
    </div>

    <div class="card">
        <div class="card-body topic-list">
            @forelse ($topics as $topic)
                <a href="{{ route('discussions.show', $topic) }}" class="list-row list-row-link">
                    <div>
                        <div class="list-title">{{ $topic->title }}</div>
                        <div class="list-meta">{{ $topic->group->group_name }} · {{ $topic->posts_count }} posts · started by {{ $topic->poster->name }}</div>
                    </div>
                    @if ($topic->category)<span class="badge badge-info">{{ $topic->category }}</span>@endif
                </a>
            @empty
                <p class="empty-state">No discussions yet. Start the first one!</p>
            @endforelse
        </div>
    </div>

    {{ $topics->links() }}

    <div class="modal" id="newTopicModal">
        <div class="modal-box">
            <h2>Create a New Topic</h2>
            <form method="POST" action="{{ route('discussions.store') }}">
                @csrf
                <label class="field-label">Group</label>
                <select class="field-input" name="group_id" required>
                    @foreach ($groups as $g)<option value="{{ $g->id }}">{{ $g->group_name }}</option>@endforeach
                </select>
                <label class="field-label">Title</label>
                <input class="field-input" type="text" name="title" required>
                <label class="field-label">Description</label>
                <textarea class="field-input" name="description" rows="3"></textarea>

                <label class="field-label">Exclude members from this conversation (optional)</label>
                <p class="list-meta" style="margin:.2rem 0 .4rem;">Excluded members won't see this topic or be able to reply — for sensitive or sub-group discussions.</p>
                <div style="max-height:140px;overflow-y:auto;border:1px solid var(--border);border-radius:10px;padding:.6rem .8rem;">
                    @foreach ($groups as $g)
                        @foreach ($g->members as $m)
                            @if ($m->id !== auth()->id())
                                <label class="checkbox-label" style="display:flex;margin-bottom:.35rem;">
                                    <input type="checkbox" name="excluded_user_ids[]" value="{{ $m->id }}"> {{ $m->name }} <span class="list-meta">({{ $g->group_name }})</span>
                                </label>
                            @endif
                        @endforeach
                    @endforeach
                </div>

                <div class="field-row-between" style="margin-top:1rem;">
                    <button type="button" class="btn btn-ghost" onclick="document.getElementById('newTopicModal').classList.remove('open')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Topic</button>
                </div>
            </form>
        </div>
    </div>
@endsection
