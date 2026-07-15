@extends('layouts.app')
@section('title', 'Create Quiz')
@section('content')
    <h1 class="page-title">Create Quiz</h1>
    <p class="page-subtitle">Home &gt; Quizzes &gt; Create Quiz</p>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('quizzes.store') }}">
                @csrf
                <div class="two-col">
                    <div>
                        <label class="field-label">Quiz Title</label>
                        <input class="field-input" type="text" name="title" required>
                    </div>
                    <div>
                        <label class="field-label">Group / Class</label>
                        <select class="field-input" name="group_id" required>
                            @foreach ($groups as $g)<option value="{{ $g->id }}">{{ $g->group_name }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div class="two-col">
                    <div>
                        <label class="field-label">Start Date &amp; Time</label>
                        <input class="field-input" type="datetime-local" name="scheduled_start" required>
                    </div>
                    <div>
                        <label class="field-label">Duration (minutes)</label>
                        <input class="field-input" type="number" name="time_limit_minutes" min="1" value="30" required>
                    </div>
                </div>
                <label class="field-label">Instructions (optional)</label>
                <textarea class="field-input" name="description" rows="2"></textarea>

                <div class="rules-box" style="margin-top:1.5rem;">
                    <p class="rules-title">✨ Generate Questions with AI</p>
                    <p class="list-meta" style="margin-bottom:.75rem;">Type a topic and let the Intelligence Subsystem draft multiple-choice questions — review and edit before publishing.</p>
                    <div class="two-col">
                        <div><label class="field-label">Topic</label><input class="field-input" id="aiTopic" placeholder="e.g. Data Structures, Normalisation, OOP"></div>
                        <div><label class="field-label">Difficulty</label>
                            <select class="field-input" id="aiDifficulty">
                                <option value="easy">Easy</option>
                                <option value="medium" selected>Medium</option>
                                <option value="hard">Hard</option>
                            </select>
                        </div>
                    </div>
                    <div class="two-col">
                        <div><label class="field-label">Number of Questions</label><input class="field-input" id="aiCount" type="number" min="1" max="15" value="5"></div>
                        <div style="display:flex;align-items:flex-end;">
                            <button type="button" class="btn btn-primary" id="aiGenerateBtn" style="width:100%;" onclick="generateAiQuestions()">✨ Generate Questions</button>
                        </div>
                    </div>
                    <p class="list-meta" id="aiStatus"></p>
                </div>

                <h3 style="margin-top:1.5rem;">Questions</h3>
                <div id="questionsWrap"></div>
                <button type="button" class="btn btn-ghost btn-sm" id="addQuestionBtn">+ Add Question</button>

                <div class="field-row-between" style="margin-top:1.5rem;">
                    <button type="submit" name="publish" value="0" class="btn btn-ghost">Save as Draft</button>
                    <button type="submit" name="publish" value="1" class="btn btn-primary">🚀 Publish Quiz</button>
                </div>
            </form>
        </div>
    </div>
@endsection
@section('scripts')
<script>
let qIndex = 0;
function addQuestion(prefill) {
    const wrap = document.getElementById('questionsWrap');
    const box = document.createElement('div');
    box.className = 'card question-box';
    const opts = prefill ? prefill.options : ['', '', '', ''];
    const q = prefill ? prefill.question : '';
    const correct = prefill ? prefill.correct_index : '';
    const marks = prefill ? prefill.marks : 1;
    box.innerHTML = `
        <label class="field-label">Question ${qIndex + 1}${prefill ? ' <span class="badge badge-info">AI-generated \u2014 review me</span>' : ''}</label>
        <input class="field-input" type="text" name="questions[${qIndex}][question]" value="${(q || '').replace(/"/g, '&quot;')}" required>
        <div class="two-col">
            <div><label class="field-label">Option A</label><input class="field-input" type="text" name="questions[${qIndex}][options][]" value="${(opts[0] || '').replace(/"/g, '&quot;')}" required></div>
            <div><label class="field-label">Option B</label><input class="field-input" type="text" name="questions[${qIndex}][options][]" value="${(opts[1] || '').replace(/"/g, '&quot;')}" required></div>
        </div>
        <div class="two-col">
            <div><label class="field-label">Option C</label><input class="field-input" type="text" name="questions[${qIndex}][options][]" value="${(opts[2] || '').replace(/"/g, '&quot;')}"></div>
            <div><label class="field-label">Option D</label><input class="field-input" type="text" name="questions[${qIndex}][options][]" value="${(opts[3] || '').replace(/"/g, '&quot;')}"></div>
        </div>
        <div class="two-col">
            <div>
                <label class="field-label">Correct Option (0-3)</label>
                <input class="field-input" type="number" name="questions[${qIndex}][correct_index]" min="0" max="3" value="${correct}" required>
            </div>
            <div>
                <label class="field-label">Marks</label>
                <input class="field-input" type="number" name="questions[${qIndex}][marks]" min="1" value="${marks}" required>
            </div>
        </div>`;
    wrap.appendChild(box);
    qIndex++;
}
document.getElementById('addQuestionBtn').addEventListener('click', () => addQuestion());
addQuestion();

async function generateAiQuestions() {
    const topic = document.getElementById('aiTopic').value.trim();
    if (!topic) { document.getElementById('aiStatus').textContent = 'Enter a topic first.'; return; }
    const btn = document.getElementById('aiGenerateBtn');
    const status = document.getElementById('aiStatus');
    btn.disabled = true;
    status.textContent = 'Generating questions…';

    try {
        const res = await fetch('{{ route("quizzes.generate") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify({
                topic,
                difficulty: document.getElementById('aiDifficulty').value,
                count: document.getElementById('aiCount').value,
            }),
        });
        const data = await res.json();
        (data.questions || []).forEach((q) => addQuestion(q));
        status.textContent = `Added ${(data.questions || []).length} AI-generated question(s) below — review and edit before publishing.`;
    } catch (e) {
        status.textContent = 'Could not generate questions right now — add them manually below.';
    } finally {
        btn.disabled = false;
    }
}
</script>
@endsection
