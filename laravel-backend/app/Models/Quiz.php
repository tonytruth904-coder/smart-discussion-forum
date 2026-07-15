<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quiz extends Model
{
    use HasFactory;

    // NOTE: column is time_limit_minutes (not time_limit) and there is no
    // auto_submit column in database/schema.sql - the app always supports
    // auto-submit-on-expiry at the application layer regardless.
    protected $fillable = [
        'title', 'description', 'creator_id', 'group_id', 'course_id',
        'time_limit_minutes', 'total_marks', 'scheduled_start', 'status', 'questions',
    ];

    protected function casts(): array
    {
        return [
            'questions' => 'array',
            'scheduled_start' => 'datetime',
            'total_marks' => 'decimal:2',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    /**
     * database/schema.sql's own sample quizzes store questions as
     * {"q": "...", "options": [...], "answer": "<matching option text>"}
     * (no per-question marks, no "correct_index"). Quizzes created through
     * this app's UI/AI generator instead use
     * {"question": "...", "options": [...], "correct_index": int, "marks": int}.
     * This normalizes either shape into the second one so the rest of the
     * app (grading, views) only ever deals with one canonical structure.
     */
    public function normalizedQuestions(): array
    {
        $raw = $this->questions ?? [];
        $count = max(1, count($raw));
        $defaultMarks = $this->total_marks > 0 ? round($this->total_marks / $count, 2) : 1;

        return collect($raw)->map(function ($q) use ($defaultMarks) {
            if (array_key_exists('question', $q) && array_key_exists('correct_index', $q)) {
                return [
                    'question' => $q['question'],
                    'options' => array_values($q['options'] ?? []),
                    'correct_index' => (int) $q['correct_index'],
                    'marks' => $q['marks'] ?? $defaultMarks,
                ];
            }

            // schema.sql sample-data shape: {q, options, answer}
            $options = array_values($q['options'] ?? []);
            $correctIndex = array_search($q['answer'] ?? null, $options, true);

            return [
                'question' => $q['q'] ?? ($q['question'] ?? ''),
                'options' => $options,
                'correct_index' => $correctIndex === false ? 0 : $correctIndex,
                'marks' => $defaultMarks,
            ];
        })->all();
    }

    /** Questions without the correct_index leaked to a student view */
    public function questionsForStudent(): array
    {
        return collect($this->normalizedQuestions())->map(function ($q) {
            unset($q['correct_index']);
            return $q;
        })->all();
    }
}
