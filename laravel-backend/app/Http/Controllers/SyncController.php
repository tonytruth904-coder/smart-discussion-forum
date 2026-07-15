<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;

/** ISyncManager implementation - SDD 5.5. Reconciles the Java client's SQLite queue with the server. */
class SyncController extends Controller
{
    /** 5.5.1 syncOnReconnect(userId, pendingQueue) */
    public function reconnect(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'pending_queue' => ['nullable', 'array'],
            'pending_queue.*.topic_id' => ['required_with:pending_queue', 'exists:topics,id'],
            'pending_queue.*.content' => ['required_with:pending_queue', 'string'],
            'pending_queue.*.local_id' => ['nullable', 'string'],
        ]);

        $flushed = [];
        foreach ($data['pending_queue'] ?? [] as $item) {
            $post = Post::create([
                'topic_id' => $item['topic_id'],
                'author_id' => $user->id,
                'group_id' => \App\Models\Topic::find($item['topic_id'])->group_id,
                'content' => $item['content'],
                'local_id' => $item['local_id'] ?? null,
                'sync_status' => 'SYNCED',
            ]);
            $flushed[] = $post;
        }

        $newMessages = Post::whereIn('group_id', $user->groups()->pluck('groups.id'))
            ->when($user->last_synced_at, fn ($q) => $q->where('created_at', '>', $user->last_synced_at))
            ->with('author')
            ->get();

        $user->update(['last_synced_at' => now()]);

        return response()->json([
            'flushed' => $flushed,
            'new_messages' => $newMessages,
            'synced_at' => now(),
        ]);
    }

    /** 5.5.2 saveOffline(postId) - acknowledges a locally-cached post from the desktop client */
    public function saveOffline(Request $request)
    {
        $data = $request->validate([
            'topic_id' => 'required|exists:topics,id',
            'content' => 'required|string',
            'local_id' => 'required|string',
        ]);

        return response()->json(['acknowledged' => true, 'local_id' => $data['local_id'], 'status' => 'PENDING']);
    }
}
