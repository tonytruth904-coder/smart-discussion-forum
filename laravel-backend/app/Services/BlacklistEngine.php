<?php

namespace App\Services;

use App\Models\Blacklist;
use App\Models\User;
use Illuminate\Support\Facades\Config;

/**
 * Intelligence Subsystem - Blacklist Engine (SDD 3.1.4 / 3.2.2)
 * Handles content scanning for postMessage() (5.2.2) and the
 * warning -> auto-blacklist escalation path (5.3.2).
 */
class BlacklistEngine
{
    // Deliberately small illustrative rule-set; a real deployment would swap
    // this for a moderation model or an external classifier call.
    protected array $bannedPatterns = [
        '/\b(idiot|stupid|dumb(ass)?)\b/i',
        '/\b(f+u+c+k+|s+h+i+t+|b+i+t+c+h+)\b/i',
        '/\b(buy\s+now|click\s+here|free\s+money|www\.[a-z0-9-]+\.[a-z]{2,})\b/i',
    ];

    /** IForumManager.postMessage() step: isFlagged <- scan(content) */
    public function scan(string $content): bool
    {
        foreach ($this->bannedPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Flood/spam-rate detection - resolves the SDD's "members post excessive
     * or irrelevant material" content-quality problem. More than 5 posts in
     * a rolling 5-minute window trips a warning.
     */
    public function isFlooding(User $user, int $limit = 5, int $windowMinutes = 5): bool
    {
        return \App\Models\Post::where('author_id', $user->id)
            ->where('created_at', '>=', now()->subMinutes($windowMinutes))
            ->count() >= $limit;
    }

    /** 5.3.2 issueWarning(userId) */
    public function issueWarning(User $user, string $reason = 'Inactivity detected'): int
    {
        $user->warnings_issued += 1;
        $user->save();

        app(NotificationService::class)->send(
            $user,
            "Warning {$user->warnings_issued} of ".Config::get('app.forum.warning_threshold').": {$reason}"
        );

        if ($user->warnings_issued >= Config::get('app.forum.warning_threshold')) {
            $this->blacklist($user, $reason, null, $user->warnings_issued);
        }

        return $user->warnings_issued;
    }

    /** Manual (admin) or automatic blacklist. banned_by = null means system-triggered. */
    public function blacklist(User $user, string $reason, ?User $admin = null, int $warningCount = 0): Blacklist
    {
        $days = Config::get('app.forum.blacklist_duration_days');

        $record = Blacklist::create([
            'user_id' => $user->id,
            'reason' => $reason,
            'banned_by' => $admin?->id,
            'warning_count' => $warningCount,
            'blacklist_status' => 'Active',
            'blacklist_timer_days' => $days,
            'expiry_date' => now()->addDays($days),
        ]);

        $user->account_status = 'BLACKLISTED';
        $user->save();

        app(NotificationService::class)->send(
            $user,
            "Your account has been blacklisted for {$days} day(s). Reason: {$reason}"
        );

        return $record;
    }

    /** IUserManager scans for accounts whose blacklist has naturally expired. */
    public function reinstateExpired(): int
    {
        $expired = Blacklist::where('blacklist_status', 'Active')
            ->where('expiry_date', '<=', now())
            ->get();

        foreach ($expired as $record) {
            $record->update(['blacklist_status' => 'Expired']);
            $record->user()->update(['account_status' => 'ACTIVE', 'warnings_issued' => 0]);
        }

        return $expired->count();
    }

    /** 5.3.3 checkInactivity() */
    public function checkInactivity(): int
    {
        $threshold = Config::get('app.forum.inactivity_days');
        $warnedCount = 0;

        User::where('account_status', 'ACTIVE')
            ->where(function ($q) use ($threshold) {
                $q->where('last_active_at', '<', now()->subDays($threshold))
                    ->orWhereNull('last_active_at');
            })
            ->each(function (User $user) use (&$warnedCount) {
                $this->issueWarning($user, 'Extended inactivity');
                $warnedCount++;
            });

        return $warnedCount;
    }
}
