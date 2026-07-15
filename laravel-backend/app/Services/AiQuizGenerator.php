<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Generates multiple-choice quiz questions for a given topic/category using
 * the Anthropic API. This is the "AI integration" requested on top of the
 * SDD's Intelligence Subsystem (3.1.4) - it lives alongside MLClassifier
 * (which classifies existing content) rather than replacing it.
 *
 * Requires ANTHROPIC_API_KEY in .env. Falls back to a deterministic template
 * bank (no network call) if the key is missing or the request fails, so quiz
 * creation never hard-breaks in an environment without API access.
 */
class AiQuizGenerator
{
    public function generate(string $topic, int $count = 5, string $difficulty = 'medium'): array
    {
        $apiKey = config('app.ai.api_key');

        if (! $apiKey) {
            Log::info('AiQuizGenerator: no ANTHROPIC_API_KEY set, using fallback template bank.');
            return $this->fallback($topic, $count);
        }

        $prompt = <<<PROMPT
        Generate exactly {$count} multiple-choice quiz questions about "{$topic}" at {$difficulty} difficulty,
        suitable for a university-level academic discussion forum quiz.

        Respond ONLY with a raw JSON array (no markdown fences, no preamble) where each element is:
        {"question": string, "options": [string, string, string, string], "correct_index": integer 0-3, "marks": integer 1-3}
        PROMPT;

        try {
            $response = Http::withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])->timeout(30)->post('https://api.anthropic.com/v1/messages', [
                'model' => config('app.ai.model'),
                'max_tokens' => 2000,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ]);

            if (! $response->successful()) {
                Log::warning('AiQuizGenerator: API error', ['status' => $response->status(), 'body' => $response->body()]);
                return $this->fallback($topic, $count);
            }

            $text = collect($response->json('content'))
                ->firstWhere('type', 'text')['text'] ?? '';

            $clean = trim(preg_replace('/```json|```/', '', $text));
            $questions = json_decode($clean, true);

            if (! is_array($questions) || empty($questions)) {
                return $this->fallback($topic, $count);
            }

            return $this->validate($questions);
        } catch (\Throwable $e) {
            Log::error('AiQuizGenerator: exception, using fallback', ['error' => $e->getMessage()]);
            return $this->fallback($topic, $count);
        }
    }

    protected function validate(array $questions): array
    {
        return collect($questions)
            ->filter(fn ($q) => isset($q['question'], $q['options'], $q['correct_index']) && count($q['options']) >= 2)
            ->map(fn ($q) => [
                'question' => (string) $q['question'],
                'options' => array_values(array_map('strval', $q['options'])),
                'correct_index' => (int) $q['correct_index'],
                'marks' => (int) ($q['marks'] ?? 1),
            ])
            ->values()
            ->all();
    }

    /** Deterministic offline fallback so the feature always returns something usable. */
    protected function fallback(string $topic, int $count): array
    {
        $bank = [
            ['question' => "Which of these best defines \"{$topic}\" in an academic context?", 'options' => ['A core theoretical concept', 'An unrelated term', 'A deprecated practice', 'None of the above'], 'correct_index' => 0, 'marks' => 1],
            ['question' => "What is a common real-world application of {$topic}?", 'options' => ['It has no practical use', 'Used in industry and research', 'Only used in fiction', 'Banned in most fields'], 'correct_index' => 1, 'marks' => 1],
            ['question' => "Which skill is most useful when studying {$topic}?", 'options' => ['Memorisation only', 'Critical thinking and analysis', 'Guessing', 'Avoiding practice'], 'correct_index' => 1, 'marks' => 1],
            ['question' => "True or False: {$topic} is considered a foundational subject in this course.", 'options' => ['True', 'False'], 'correct_index' => 0, 'marks' => 1],
            ['question' => "What's the best first step when approaching a new problem in {$topic}?", 'options' => ['Understand the requirements', 'Start coding immediately', 'Skip planning', 'Ignore documentation'], 'correct_index' => 0, 'marks' => 1],
        ];

        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $out[] = $bank[$i % count($bank)];
        }

        return $out;
    }
}
