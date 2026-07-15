<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Mark;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\AiQuizGenerator;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** IQuizManager implementation - SDD 5.4 */
class QuizController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $groupIds = $user->groups()->pluck('groups.id');

        $quizzes = Quiz::whereIn('group_id', $groupIds)
            ->when(! $user->isLecturer() && ! $user->isAdmin(), fn ($q) => $q->whereIn('status', ['ANNOUNCED', 'ACTIVE', 'CLOSED']))
            ->with('attempts')
            ->latest()
            ->get();

        return view('dashboard.quizzes', ['quizzes' => $quizzes, 'groups' => $user->groups]);
    }

    public function create(Request $request)
    {
        return view('dashboard.quiz-create', ['groups' => $request->user()->groups]);
    }

    /**
     * AI-integration endpoint: generates questions for a topic/category on
     * demand so lecturers don't have to write every question by hand.
     * Called via fetch() from the "✨ Generate with AI" button.
     */
    public function generateQuestions(Request $request, AiQuizGenerator $ai)
    {
        $data = $request->validate([
            'topic' => ['required', 'string', 'max:150'],
            'count' => ['nullable', 'integer', 'min:1', 'max:15'],
            'difficulty' => ['nullable', 'in:easy,medium,hard'],
        ]);

        $questions = $ai->generate($data['topic'], $data['count'] ?? 5, $data['difficulty'] ?? 'medium');

        return response()->json(['questions' => $questions]);
    }

    /** 5.4.1 createQuiz(config) */
    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'group_id' => ['required', 'exists:groups,id'],
            'time_limit_minutes' => ['required', 'integer', 'min:1'],
            'scheduled_start' => ['required', 'date'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.question' => ['required', 'string'],
            'questions.*.options' => ['required', 'array', 'min:2'],
            'questions.*.correct_index' => ['required', 'integer'],
            'questions.*.marks' => ['required', 'integer', 'min:1'],
            'publish' => ['nullable', 'boolean'],
        ]);

        // Reject with validation warning if scheduling startTime is set in the past (5.4.1 step 2)
        if (\Carbon\Carbon::parse($data['scheduled_start'])->isPast()) {
            return back()->withErrors(['scheduled_start' => 'Quiz start time must be in the future.'])->withInput();
        }

        $totalMarks = collect($data['questions'])->sum('marks');

        $quiz = Quiz::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'creator_id' => $request->user()->id,
            'group_id' => $data['group_id'],
            'time_limit_minutes' => $data['time_limit_minutes'],
            'total_marks' => $totalMarks,
            'scheduled_start' => $data['scheduled_start'],
            'status' => 'DRAFT',
            'questions' => $data['questions'],
        ]);

        if ($request->boolean('publish')) {
            return $this->publish($request, $quiz);
        }

        return redirect()->route('quizzes.index')->with('toast', ['type' => 'success', 'message' => 'Quiz saved as draft.']);
    }

    /** 5.4.2 publishQuiz(quizId) */
    public function publish(Request $request, Quiz $quiz, ?NotificationService $notify = null)
    {
        $notify ??= app(NotificationService::class);

        // Pre-configuration enforcement per SDD Constraints: cannot publish once past its own start
        if ($quiz->scheduled_start->isPast()) {
            return back()->withErrors(['scheduled_start' => 'Cannot publish: scheduled start time has already passed.']);
        }

        $quiz->update(['status' => 'ANNOUNCED']);

        $students = $quiz->group->members()->wherePivot('group_role', 'member')->get();
        $notify->sendToMany($students, "New quiz announced: {$quiz->title} on ".$quiz->scheduled_start->format('d M Y H:i'));

        return redirect()->route('quizzes.index')->with('toast', ['type' => 'success', 'message' => 'Quiz published to students.']);
    }

    /** Student begins/resumes an attempt; enforces "late joiner gets remaining time only" */
    public function attempt(Request $request, Quiz $quiz)
    {
        $user = $request->user();

        if ($quiz->scheduled_start->isFuture()) {
            return back()->withErrors(['quiz' => 'This quiz has not started yet.']);
        }

        $attempt = QuizAttempt::firstOrCreate(
            ['quiz_id' => $quiz->id, 'user_id' => $user->id],
            function () use ($quiz) {
                $elapsedAtJoin = max(0, now()->diffInSeconds($quiz->scheduled_start));
                $fullWindow = $quiz->time_limit_minutes * 60;
                // No extension for late joiners: remaining = fullWindow - elapsed since quiz start
                $remaining = max(0, $fullWindow - $elapsedAtJoin);

                return [
                    'start_time' => now(),
                    'allowed_seconds' => $remaining,
                ];
            }
        );

        if ($attempt->submitted_at) {
            return redirect()->route('quizzes.results', $attempt);
        }

        if ($attempt->secondsRemaining() <= 0) {
            return $this->autoSubmit($attempt);
        }

        $quiz->update(['status' => 'ACTIVE']);

        return view('dashboard.quiz-attempt', ['quiz' => $quiz, 'attempt' => $attempt]);
    }

    /** 5.4.3 submitAttempt(attemptId, answers) */
    public function submit(Request $request, QuizAttempt $attempt)
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);

        $data = $request->validate(['answers' => 'required|array']);

        return $this->grade($attempt, $data['answers'], $attempt->secondsRemaining() <= 0);
    }

    protected function autoSubmit(QuizAttempt $attempt)
    {
        return $this->grade($attempt, $attempt->answers ?? [], true);
    }

    protected function grade(QuizAttempt $attempt, array $answers, bool $autoSubmitted)
    {
        $quiz = $attempt->quiz;
        $score = 0;

        foreach ($quiz->normalizedQuestions() as $i => $question) {
            if (($answers[$i] ?? null) === $question['correct_index']) {
                $score += $question['marks'];
            }
        }

        $attempt->update([
            'answers' => $answers,
            'submitted_at' => now(),
            'auto_submitted' => $autoSubmitted,
            'score' => $score,
        ]);

        Mark::updateOrCreate(
            ['user_id' => $attempt->user_id, 'quiz_id' => $quiz->id],
            ['score' => $score, 'completion_date' => now()]
        );

        // Participation-based grading (SDD 1.2): quiz completion contributes
        // to the same engagement score discussions do.
        $attempt->user()->increment('participation_score', 5 + $score);

        return request()->expectsJson()
            ? response()->json(['score' => $score, 'auto_submitted' => $autoSubmitted])
            : redirect()->route('quizzes.results', $attempt);
    }

    public function results(QuizAttempt $attempt)
    {
        abort_unless($attempt->user_id === request()->user()->id || request()->user()->isLecturer() || request()->user()->isAdmin(), 403);

        return view('dashboard.quiz-results', ['attempt' => $attempt->load('quiz')]);
    }

    /** 5.4.4 generateReport(quizId) */
    public function report(Quiz $quiz)
    {
        $attempts = $quiz->attempts()->whereNotNull('submitted_at')->with('user')->get();

        $report = [
            'average' => round((float) $attempts->avg('score'), 1),
            'highest' => (int) $attempts->max('score'),
            'lowest' => (int) $attempts->min('score'),
            'per_student' => $attempts->map(fn ($a) => [
                'user' => $a->user->name,
                'score' => $a->score,
                'total' => $quiz->total_marks,
                'auto_submitted' => $a->auto_submitted,
            ]),
        ];

        return request()->expectsJson()
            ? response()->json($report)
            : view('dashboard.quiz-report', ['quiz' => $quiz, 'report' => $report]);
    }
}
