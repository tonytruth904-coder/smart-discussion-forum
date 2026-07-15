<?php

namespace App\Http\Controllers;

use App\Services\MLClassifier;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, MLClassifier $ml)
    {
        $user = $request->user();
        $groupIds = $user->groups()->pluck('groups.id');

        $data = [
            'groups' => $user->groups()->withCount('topics')->get(),
            'quizzesDue' => \App\Models\Quiz::whereIn('group_id', $groupIds)
                ->where('status', 'ANNOUNCED')
                ->where('scheduled_start', '>=', now())
                ->whereDoesntHave('attempts', fn ($q) => $q->where('user_id', $user->id))
                ->orderBy('scheduled_start')
                ->get(),
            'avgScore' => round((float) $user->marks()->avg('score'), 1),
            'unreadCount' => $user->notificationsFeed()->where('is_read', false)->count(),
            'recentActivity' => $user->notificationsFeed()->latest()->limit(6)->get(),
            'upcomingQuizzes' => \App\Models\Quiz::whereIn('group_id', $groupIds)
                ->whereIn('status', ['ANNOUNCED', 'ACTIVE'])
                ->orderBy('scheduled_start')
                ->limit(5)
                ->get(),
            'recommendations' => $ml->recommend($user, 5),
        ];

        return view('dashboard.index', $data);
    }

    /** GET /api/dashboard/summary consumed by the Java Desktop Client */
    public function apiSummary(Request $request)
    {
        $user = $request->user();
        $groupIds = $user->groups()->pluck('groups.id');

        return response()->json([
            'groups' => $user->groups()->withCount('topics')->get(),
            'quizzes_due' => \App\Models\Quiz::whereIn('group_id', $groupIds)
                ->where('status', 'ANNOUNCED')->count(),
            'avg_score' => round((float) $user->marks()->avg('score'), 1),
            'unread_messages' => $user->notificationsFeed()->where('is_read', false)->count(),
            'recent_activity' => $user->notificationsFeed()->latest()->limit(10)->get(),
        ]);
    }
}
