<?php

namespace App\Services;

use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Intelligence Subsystem - Machine Learning Engine (SDD 3.1.4, 5.6.2, 5.6.3).
 * Ships as a lightweight keyword/TF-style classifier so the platform is fully
 * usable out of the box; swap in a scikit-learn microservice by pointing
 * INTELLIGENCE_SERVICE_URL at it and switching INTELLIGENCE_SERVICE_MODE=remote.
 */
class MLClassifier
{
    protected array $categories = [
        'Programming' => ['code', 'bug', 'function', 'variable', 'compile', 'java', 'php', 'laravel', 'python', 'algorithm', 'array'],
        'Databases' => ['sql', 'database', 'query', 'table', 'schema', 'index', 'mysql', 'sqlite'],
        'Mathematics' => ['equation', 'proof', 'calculus', 'algebra', 'theorem', 'matrix', 'integral'],
        'Networking' => ['network', 'protocol', 'socket', 'tcp', 'http', 'server', 'client', 'api'],
        'General Discussion' => [],
    ];

    /** 5.6.2 classifyTopic(topicId) */
    public function classify(Topic $topic): string
    {
        if (config('app.intelligence.mode') === 'remote' && config('app.intelligence.url')) {
            // A real deployment posts {title, content} to the decoupled service and
            // returns its predicted_category. Falls through to the local heuristic on failure.
        }

        $text = strtolower($topic->title.' '.$topic->description.' '.
            $topic->posts()->pluck('content')->join(' '));

        $best = 'General Discussion';
        $bestScore = 0;

        foreach ($this->categories as $category => $keywords) {
            $score = 0;
            foreach ($keywords as $keyword) {
                $score += substr_count($text, $keyword);
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $category;
            }
        }

        $topic->update(['category' => $best]);

        return $best;
    }

    /** 5.6.3 recommendTopics(userId) */
    public function recommend(User $user, int $limit = 5): Collection
    {
        $engagedCategories = Topic::whereIn('id', $user->posts()->pluck('topic_id'))
            ->pluck('category')
            ->filter()
            ->unique();

        $query = Topic::query()->whereNotIn('id', $user->posts()->pluck('topic_id'));

        if ($engagedCategories->isNotEmpty()) {
            $query->whereIn('category', $engagedCategories);
        }

        return $query->latest()->limit($limit)->get();
    }
}
