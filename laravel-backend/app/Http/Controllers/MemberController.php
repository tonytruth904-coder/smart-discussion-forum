<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\BlacklistEngine;
use Illuminate\Http\Request;

/** Admin-facing member management, backed by IUserManager + BlacklistEngine (SDD 5.3 / Table 3) */
class MemberController extends Controller
{
    public function index(Request $request)
    {
        // Solves the SDD's "Participation is unmonitored" core problem:
        // ranks every member by a weighted engagement score so admins can see
        // top contributors and dormant accounts at a glance (Table 1
        // IAnalyticsEngine.getGroupStatistics "topContributors" made platform-wide).
        $members = User::withCount('posts')
            ->withCount(['quizAttempts as completed_quizzes' => fn ($q) => $q->whereNotNull('submitted_at')])
            ->when($request->search, fn ($q) => $q->where('name', 'like', '%'.$request->search.'%')
                ->orWhere('email', 'like', '%'.$request->search.'%'))
            ->get()
            ->map(function (User $u) {
                $u->engagement_label = $u->engagementLabel();

                return $u;
            })
            ->sortByDesc('participation_score')
            ->values();

        $mostActive = $members->where('engagement_label', 'active')->take(3)->pluck('id');
        $dormantCount = $members->where('engagement_label', 'dormant')->count();

        return view('dashboard.members', [
            'members' => $members,
            'mostActiveIds' => $mostActive,
            'dormantCount' => $dormantCount,
        ]);
    }

    public function warn(Request $request, User $user, BlacklistEngine $engine)
    {
        $reason = $request->input('reason', 'Inactivity detected');
        $count = $engine->issueWarning($user, $reason);

        return back()->with('toast', ['type' => 'success', 'message' => "Warning issued ({$count} of ".config('app.forum.warning_threshold').')']);
    }

    public function blacklist(Request $request, User $user, BlacklistEngine $engine)
    {
        $data = $request->validate(['reason' => 'required|string|max:255']);
        $engine->blacklist($user, $data['reason'], $request->user());

        return back()->with('toast', ['type' => 'success', 'message' => "{$user->name} has been blacklisted."]);
    }

    public function reinstate(User $user)
    {
        $user->activeBlacklist?->update(['blacklist_status' => 'Expired']);
        $user->update(['account_status' => 'ACTIVE', 'warnings_issued' => 0]);

        return back()->with('toast', ['type' => 'success', 'message' => "{$user->name} reinstated."]);
    }

    public function sweepInactivity(BlacklistEngine $engine)
    {
        $count = $engine->checkInactivity();

        return back()->with('toast', ['type' => 'success', 'message' => "Inactivity sweep complete: {$count} member(s) warned."]);
    }
}
