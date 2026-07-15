<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Services\MLClassifier;
use Illuminate\Http\Request;

/** IAnalyticsEngine implementation - SDD 5.6 */
class AnalyticsController extends Controller
{
    public function index(Request $request, MLClassifier $ml)
    {
        $groups = $request->user()->groups;
        $stats = $groups->mapWithKeys(fn ($g) => [$g->id => $this->getGroupStatistics($g)]);

        return view('dashboard.analytics', [
            'groups' => $groups,
            'stats' => $stats,
            'recommendations' => $ml->recommend($request->user(), 6),
        ]);
    }

    /** 5.6.1 getGroupStatistics(groupId) */
    public function getGroupStatistics(Group $group): array
    {
        $memberIds = $group->members()->pluck('users.id');
        $totalPosts = \App\Models\Post::where('group_id', $group->id)->count();
        $activeMembers = \App\Models\User::whereIn('id', $memberIds)
            ->where('last_active_at', '>=', now()->subDays(7))->count();

        $topContributors = \App\Models\Post::where('group_id', $group->id)
            ->selectRaw('author_id, count(*) as posts_count')
            ->groupBy('author_id')
            ->orderByDesc('posts_count')
            ->limit(5)
            ->with('author')
            ->get();

        $quizIds = \App\Models\Quiz::where('group_id', $group->id)->pluck('id');
        $participationRate = $quizIds->isEmpty() ? 0 : round(
            \App\Models\QuizAttempt::whereIn('quiz_id', $quizIds)->whereNotNull('submitted_at')->count()
            / max(1, $memberIds->count() * max(1, $quizIds->count())) * 100, 1
        );

        return [
            'total_posts' => $totalPosts,
            'active_members' => $activeMembers,
            'top_contributors' => $topContributors,
            'quiz_participation_rate' => $participationRate,
        ];
    }

    public function apiGroupStats(Group $group)
    {
        return response()->json($this->getGroupStatistics($group));
    }
}
