@extends('layouts.app')
@section('title', $topic->title)
@section('content')
    <div class="page-header-row">
        <div>
            <h1 class="page-title">{{ $topic->title }}</h1>
            <p class="page-subtitle">{{ $topic->description }}</p>
        </div>
        <a href="{{ route('discussions.export', $topic) }}" class="btn btn-ghost">⬇ Export PDF</a>
    </div>

    <div class="card">
        <div class="card-body thread">
            @forelse ($posts as $post)
                <div class="post-bubble">
                    <div class="post-author">{{ $post->author->name }} <span class="list-meta">· {{ $post->created_at->diffForHumans() }}</span></div>
                    <div class="post-content">{{ $post->content }}</div>
                    <div class="post-actions">
                        <button class="btn btn-xs" onclick="shareTopicPost({{ $post->id }}, 'facebook')">Facebook</button>
                        <button class="btn btn-xs" onclick="shareTopicPost({{ $post->id }}, 'x')">X</button>
                        <button class="btn btn-xs" onclick="shareTopicPost({{ $post->id }}, 'whatsapp')">WhatsApp</button>
                    </div>
                </div>
            @empty
                <p class="empty-state">Be the first to reply!</p>
            @endforelse
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('discussions.posts.store', $topic) }}">
                @csrf
                <textarea class="field-input" name="content" rows="3" placeholder="Write a reply..." required></textarea>
                <button type="submit" class="btn btn-primary" style="margin-top:.75rem;">Post Reply</button>
            </form>
        </div>
    </div>
@endsection
@section('scripts')
<script>
function shareTopicPost(postId, platform) {
    fetch(`/posts/${postId}/share`, {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
        body: JSON.stringify({platform})
    }).then(r => r.json()).then(data => window.open(data.external_link, '_blank'));
}
</script>
@endsection
