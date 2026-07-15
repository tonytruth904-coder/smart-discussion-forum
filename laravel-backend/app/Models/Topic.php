<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Topic extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'description', 'group_id', 'original_poster', 'category', 'post_count'];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'original_poster');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class)->orderBy('created_at');
    }

    /** Selective communication (SDD 1.2) - members excluded from this conversation */
    public function excludedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'topic_exclusions');
    }

    public function excludes(User $user): bool
    {
        return $this->original_poster !== $user->id
            && $this->excludedUsers()->where('users.id', $user->id)->exists();
    }
}
