<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Post;
use App\Models\Topic;
use App\Services\BlacklistEngine;
use App\Services\MLClassifier;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

/** IForumManager implementation - SDD 5.2 */
class TopicController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $groupIds = $user->groups()->pluck('groups.id');

        // Selective communication (SDD 1.2): topics that exclude this user never surface for them.
        $excludedTopicIds = $user->excludedFromTopics()->pluck('topics.id');

        $topics = Topic::whereIn('group_id', $groupIds)
            ->whereNotIn('id', $excludedTopicIds)
            ->when($request->search, fn ($q) => $q->where('title', 'like', '%'.$request->search.'%'))
            ->when($request->group_id, fn ($q) => $q->where('group_id', $request->group_id))
            ->withCount('posts')
            ->latest()
            ->paginate(10);

        return view('dashboard.discussions', [
            'topics' => $topics,
            'groups' => $user->groups,
        ]);
    }

    public function show(Request $request, Topic $topic)
    {
        abort_if($topic->excludes($request->user()), 403, 'You have been excluded from this conversation.');

        [$topicData, $relatedPosts] = $this->filterTopic($topic);

        return view('dashboard.topic', [
            'topic' => $topicData,
            'posts' => $relatedPosts,
            'groupMembers' => $topic->group->members()->where('users.id', '!=', $request->user()->id)->get(),
        ]);
    }

    /** 5.2.1 createTopic(groupId, title) */
    public function store(Request $request)
    {
        $data = $request->validate([
            'group_id' => ['required', 'exists:groups,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'excluded_user_ids' => ['nullable', 'array'],
            'excluded_user_ids.*' => ['exists:users,id'],
        ]);

        $group = Group::findOrFail($data['group_id']);
        if (! $group->members()->where('users.id', $request->user()->id)->exists()) {
            return response()->json(['message' => 'Forbidden: not a member of this group'], 403);
        }

        $topic = Topic::create([
            'group_id' => $group->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'original_poster' => $request->user()->id,
        ]);

        // Selective communication (SDD 1.2) - creator can exclude specific
        // group members from this particular conversation.
        if (! empty($data['excluded_user_ids'])) {
            $topic->excludedUsers()->sync($data['excluded_user_ids']);
        }

        return $request->expectsJson()
            ? response()->json($topic, 201)
            : redirect()->route('discussions.show', $topic)->with('toast', ['type' => 'success', 'message' => 'Topic created.']);
    }

    /** Let the topic creator add/remove exclusions after the fact */
    public function updateExclusions(Request $request, Topic $topic)
    {
        abort_unless($topic->original_poster === $request->user()->id, 403);

        $data = $request->validate(['excluded_user_ids' => ['nullable', 'array']]);
        $topic->excludedUsers()->sync($data['excluded_user_ids'] ?? []);

        return back()->with('toast', ['type' => 'success', 'message' => 'Conversation membership updated.']);
    }

    /** 5.2.2 postMessage(topicId, content) */
    public function storePost(Request $request, Topic $topic, BlacklistEngine $blacklist, NotificationService $notify)
    {
        abort_if($topic->excludes($request->user()), 403, 'You have been excluded from this conversation.');

        $data = $request->validate([
            'content' => ['required', 'string', 'max:5000'],
            'receiver_id' => ['nullable', 'exists:users,id'],
        ]);

        if ($blacklist->scan($data['content'])) {
            $message = 'Message blocked: violates forum rules';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->withErrors(['content' => $message]);
        }

        // Flood control (SDD 1.2 "Content quality is degrading" - excessive
        // posting buries answers under unrelated volume).
        if ($blacklist->isFlooding($request->user())) {
            $blacklist->issueWarning($request->user(), 'Posting too frequently (flood control)');
            $message = 'You are posting too quickly. Please slow down — a warning has been recorded.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 429)
                : back()->withErrors(['content' => $message]);
        }

        $post = Post::create([
            'topic_id' => $topic->id,
            'author_id' => $request->user()->id,
            'receiver_id' => $data['receiver_id'] ?? null,
            'group_id' => $topic->group_id,
            'content' => $data['content'],
            'sync_status' => 'SYNCED',
        ]);

        $topic->increment('post_count');
        $request->user()->increment('participation_score', 2); // participation-based grading, SDD 1.2

        if ($post->author_id !== $topic->original_poster) {
            $notify->send($topic->poster, "New reply on your topic: {$topic->title}");
        }

        // Asynchronous classification per SDD 3.1.4 (queued job in production;
        // dispatched inline here since no queue worker runs in this sandbox)
        dispatch(function () use ($topic) {
            app(MLClassifier::class)->classify($topic->fresh());
        })->afterResponse();

        return $request->expectsJson()
            ? response()->json($post, 201)
            : back()->with('toast', ['type' => 'success', 'message' => 'Message posted.']);
    }

    /** 5.2.3 filterTopic(topicId) */
    public function filterTopic(Topic $topic): array
    {
        return [$topic, $topic->posts()->with('author')->orderBy('created_at')->get()];
    }

    public function apiFilter(Topic $topic)
    {
        [$topicData, $relatedPosts] = $this->filterTopic($topic);

        return response()->json(['topic' => $topicData, 'posts' => $relatedPosts]);
    }

    /** 5.2.4 exportToPDF(topicId) */
    public function exportToPdf(Topic $topic)
    {
        [$topicData, $relatedPosts] = $this->filterTopic($topic);

        $pdf = Pdf::loadView('exports.topic-pdf', ['topic' => $topicData, 'posts' => $relatedPosts]);
        $filename = 'topic-'.$topic->id.'-'.now()->format('Ymd-His').'.pdf';
        Storage::disk('exports')->put($filename, $pdf->output());

        return $pdf->download($filename);
    }

    /** 5.5.3 forwardToSocial(postId, platform) */
    public function forwardToSocial(Request $request, Post $post)
    {
        $data = $request->validate(['platform' => 'required|in:facebook,x,whatsapp']);
        $text = urlencode(substr($post->content, 0, 200));
        $shareUrl = route('discussions.show', $post->topic_id);

        $links = [
            'facebook' => "https://www.facebook.com/sharer/sharer.php?u={$shareUrl}",
            'x' => "https://twitter.com/intent/tweet?text={$text}&url={$shareUrl}",
            'whatsapp' => "https://wa.me/?text={$text}%20{$shareUrl}",
        ];

        return response()->json(['external_link' => $links[$data['platform']]]);
    }
}
