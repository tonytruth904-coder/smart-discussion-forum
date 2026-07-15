<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAttempt extends Model
{
    use HasFactory;

    // database/schema.sql's quiz_attempts table has no created_at/updated_at columns.
    public $timestamps = false;

    protected $fillable = [
        'quiz_id', 'user_id', 'start_time', 'allowed_seconds',
        'submitted_at', 'answers', 'auto_submitted', 'score',
    ];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'start_time' => 'datetime',
            'submitted_at' => 'datetime',
            'auto_submitted' => 'boolean',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function secondsRemaining(): int
    {
        $elapsed = now()->diffInSeconds($this->start_time);
        return max(0, $this->allowed_seconds - $elapsed);
    }
}
