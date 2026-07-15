@extends('layouts.app')
@section('title', $quiz->title)
@section('content')
    <div class="page-header-row">
        <h1 class="page-title">{{ $quiz->title }}</h1>
        <div class="timer-pill" id="timerPill">⏱ <span id="timeRemaining">--:--</span></div>
    </div>

    <form id="quizForm" method="POST" action="{{ route('quizzes.submit', $attempt) }}">
        @csrf
        <div class="quiz-attempt-grid">
            <div class="card question-nav">
                <div class="card-body">
                    <p class="list-meta">Questions</p>
                    <div class="qnav-grid" id="qNavGrid"></div>
                    <div class="qnav-legend">
                        <span><i class="dot dot-answered"></i> Answered</span>
                        <span><i class="dot dot-unanswered"></i> Not answered</span>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-body" id="questionsContainer">
                    @foreach ($quiz->questionsForStudent() as $i => $q)
                        <div class="quiz-question" data-index="{{ $i }}" style="{{ $i === 0 ? '' : 'display:none;' }}">
                            <p class="list-meta">Question {{ $i + 1 }} of {{ count($quiz->questionsForStudent()) }}</p>
                            <h3>{{ $q['question'] }}</h3>
                            @foreach ($q['options'] as $oi => $opt)
                                @if($opt !== '')
                                <label class="option-row">
                                    <input type="radio" name="answers[{{ $i }}]" value="{{ $oi }}"> {{ $opt }}
                                </label>
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                    <div class="field-row-between" style="margin-top:1.5rem;">
                        <button type="button" class="btn btn-ghost" id="prevBtn">Previous</button>
                        <button type="button" class="btn btn-ghost" id="nextBtn">Next</button>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block" style="margin-top:1rem;">🚀 Submit Quiz</button>
                </div>
            </div>
        </div>
    </form>
@endsection
@section('scripts')
<script>
const totalQuestions = {{ count($quiz->questionsForStudent()) }};
let secondsRemaining = {{ $attempt->secondsRemaining() }};
let current = 0;

function renderNav() {
    const grid = document.getElementById('qNavGrid');
    grid.innerHTML = '';
    for (let i = 0; i < totalQuestions; i++) {
        const answered = document.querySelector(`input[name="answers[${i}]"]:checked`);
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'qnav-btn ' + (answered ? 'answered' : '') + (i === current ? ' current' : '');
        btn.textContent = i + 1;
        btn.onclick = () => showQuestion(i);
        grid.appendChild(btn);
    }
}
function showQuestion(i) {
    document.querySelectorAll('.quiz-question').forEach(el => el.style.display = 'none');
    document.querySelector(`.quiz-question[data-index="${i}"]`).style.display = '';
    current = i;
    renderNav();
}
document.getElementById('prevBtn').onclick = () => showQuestion(Math.max(0, current - 1));
document.getElementById('nextBtn').onclick = () => showQuestion(Math.min(totalQuestions - 1, current + 1));
document.getElementById('questionsContainer').addEventListener('change', renderNav);
renderNav();

function tick() {
    if (secondsRemaining <= 0) {
        document.getElementById('timeRemaining').textContent = '00:00';
        document.getElementById('quizForm').submit(); // auto-submit on expiry
        return;
    }
    const m = String(Math.floor(secondsRemaining / 60)).padStart(2, '0');
    const s = String(secondsRemaining % 60).padStart(2, '0');
    document.getElementById('timeRemaining').textContent = `${m}:${s}`;
    secondsRemaining--;
    setTimeout(tick, 1000);
}
tick();
</script>
@endsection
