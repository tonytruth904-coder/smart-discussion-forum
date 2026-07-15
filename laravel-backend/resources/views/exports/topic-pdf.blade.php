<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1a1a1a; }
        h1 { color: #0f5132; border-bottom: 2px solid #0f5132; padding-bottom: 8px; }
        .post { margin-bottom: 14px; padding: 10px; border-left: 3px solid #0f5132; background: #f6faf7; }
        .author { font-weight: bold; }
        .meta { color: #666; font-size: 11px; }
    </style>
</head>
<body>
    <h1>{{ $topic->title }}</h1>
    <p class="meta">{{ $topic->group->group_name }} · exported {{ now()->format('d M Y H:i') }}</p>
    @foreach ($posts as $post)
        <div class="post">
            <div class="author">{{ $post->author->name }} <span class="meta">{{ $post->created_at->format('d M Y H:i') }}</span></div>
            <div>{{ $post->content }}</div>
        </div>
    @endforeach
</body>
</html>
