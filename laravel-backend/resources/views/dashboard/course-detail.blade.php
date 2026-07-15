@extends('layouts.app')
@section('title', $course->course_code)
@section('content')
    <h1 class="page-title">{{ $course->course_code }} — {{ $course->course_name }}</h1>
    <p class="page-subtitle">{{ $course->description }}</p>

    <div class="card">
        <div class="card-body">
            <table class="data-table">
                <thead><tr><th>Student</th><th>Attendance</th><th>Average Grade</th>@if(auth()->user()->isLecturer() || auth()->user()->isAdmin())<th>Actions</th>@endif</tr></thead>
                <tbody>
                @forelse ($students as $s)
                    <tr>
                        <td>{{ $s->name }}<div class="list-meta">{{ $s->email }}</div></td>
                        <td>{{ $s->attendance_percentage }}%</td>
                        <td>{{ $s->average_grade }}%</td>
                        @if (auth()->user()->isLecturer() || auth()->user()->isAdmin())
                        <td class="table-actions">
                            <button class="btn btn-xs" onclick="const el=document.getElementById('attend-{{ $s->id }}'); el.style.display = el.style.display==='none' ? 'block' : 'none';">Mark Attendance</button>
                            <button class="btn btn-xs" onclick="const el=document.getElementById('grade-{{ $s->id }}'); el.style.display = el.style.display==='none' ? 'block' : 'none';">Add Grade</button>
                        </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-state">No students enrolled yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if (auth()->user()->isLecturer() || auth()->user()->isAdmin())
        @foreach ($students as $s)
            <div class="modal-box" id="attend-{{ $s->id }}" style="display:none;margin-top:1rem;">
                <form method="POST" action="{{ route('courses.attendance', $course) }}">
                    @csrf
                    <input type="hidden" name="student_id" value="{{ $s->id }}">
                    <h3>Mark Attendance — {{ $s->name }}</h3>
                    <label class="field-label">Date</label>
                    <input class="field-input" type="date" name="session_date" value="{{ now()->toDateString() }}" required>
                    <label class="field-label">Status</label>
                    <select class="field-input" name="status">
                        <option value="present">Present</option><option value="absent">Absent</option><option value="excused">Excused</option>
                    </select>
                    <button class="btn btn-primary" style="margin-top:.75rem;">Save</button>
                </form>
            </div>
            <div class="modal-box" id="grade-{{ $s->id }}" style="display:none;margin-top:1rem;">
                <form method="POST" action="{{ route('courses.grades', $course) }}">
                    @csrf
                    <input type="hidden" name="student_id" value="{{ $s->id }}">
                    <h3>Add Grade — {{ $s->name }}</h3>
                    <label class="field-label">Type</label>
                    <select class="field-input" name="assessment_type">
                        <option value="quiz">Quiz</option><option value="assignment">Assignment</option><option value="participation">Participation</option><option value="exam">Exam</option>
                    </select>
                    <div class="two-col">
                        <div><label class="field-label">Score</label><input class="field-input" type="number" step="0.01" name="score" required></div>
                        <div><label class="field-label">Max Score</label><input class="field-input" type="number" step="0.01" name="max_score" value="100" required></div>
                    </div>
                    <button class="btn btn-primary" style="margin-top:.75rem;">Save</button>
                </form>
            </div>
        @endforeach
    @endif

    <script>
        // Reuse the .modal-box style inline (not the overlay) as a simple toggle panel here.
        document.querySelectorAll('.modal-box').forEach(el => {
            el.style.display = 'none';
            el.classList.add('inline-panel');
        });
    </script>
@endsection
