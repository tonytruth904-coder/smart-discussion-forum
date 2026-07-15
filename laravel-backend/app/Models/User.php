<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

// Parent User class per SDD Figure 3.4 generalisation hierarchy (Student/Lecturer/Administrator extend User)
// Column names here follow database/schema.sql (the authoritative Smart_Discussion_Forum DDL), not Laravel's defaults.
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'username', 'email', 'password_hash', 'role',
        'account_status', 'warnings_issued', 'participation_score',
        'last_active_at', 'last_synced_at',
    ];

    protected $hidden = ['password_hash', 'remember_token'];

    protected function casts(): array
    {
        return [
            'last_active_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'participation_score' => 'decimal:2',
            'password_hash' => 'hashed',
        ];
    }

    /**
     * schema.sql names the column password_hash, not password - tell
     * Laravel's auth guard where to actually find it so Auth::attempt(),
     * Hash::check(), Sanctum, etc. all keep working unmodified.
     */
    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function getAuthPasswordName()
    {
        return 'password_hash';
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isLecturer(): bool
    {
        return $this->role === 'lecturer';
    }

    public function isBlacklisted(): bool
    {
        return $this->account_status === 'BLACKLISTED'
            && $this->activeBlacklist()->where('expiry_date', '>', now())->exists();
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_members')->withPivot('group_role', 'join_date');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class);
    }

    public function blacklistRecords(): HasMany
    {
        return $this->hasMany(Blacklist::class);
    }

    public function activeBlacklist()
    {
        return $this->hasOne(Blacklist::class)->where('blacklist_status', 'Active')->latestOfMany();
    }

    public function notificationsFeed(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /** Topics this user has been selectively excluded from (SDD 1.2) */
    public function excludedFromTopics(): BelongsToMany
    {
        return $this->belongsToMany(Topic::class, 'topic_exclusions');
    }

    // ---- Student Management System relations (database/schema.sql) ----

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'student_id');
    }

    public function coursesTaught(): HasMany
    {
        return $this->hasMany(Course::class, 'lecturer_id');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(Attendance::class, 'student_id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'student_id');
    }

    /** Simple weighted participation/engagement label used by the admin leaderboard */
    public function engagementLabel(): string
    {
        if ($this->isBlacklisted()) {
            return 'blacklisted';
        }
        if (! $this->last_active_at || $this->last_active_at->lt(now()->subDays(config('app.forum.inactivity_days')))) {
            return 'dormant';
        }

        return 'active';
    }
}
