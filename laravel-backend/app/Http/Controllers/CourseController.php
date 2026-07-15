<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\Grade;
use Illuminate\Http\Request;

/**
 * Surfaces the Student Management System tables from database/schema.sql
 * (courses, enrollments, attendance, grades) that sit alongside the
 * discussion-forum schema.
 */
class CourseController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $courses = Course::withCount(['enrollments', 'grades'])
            ->with('lecturer')
            ->when($user->isLecturer(), fn ($q) => $q->where('lecturer_id', $user->id))
            ->when(! $user->isLecturer() && ! $user->isAdmin(), fn ($q) => $q->whereHas('enrollments', fn ($e) => $e->where('student_id', $user->id)))
            ->orderBy('course_code')
            ->get();

        return view('dashboard.courses', ['courses' => $courses]);
    }

    public function show(Request $request, Course $course)
    {
        $user = $request->user();
        abort_unless(
            $user->isAdmin()
            || ($user->isLecturer() && $course->lecturer_id === $user->id)
            || $course->students()->where('users.id', $user->id)->exists(),
            403
        );

        $students = $course->students()->get()->map(function ($student) use ($course) {
            $attendance = Attendance::where('course_id', $course->id)->where('student_id', $student->id)->get();
            $present = $attendance->where('status', 'present')->count();
            $grades = Grade::where('course_id', $course->id)->where('student_id', $student->id)->get();

            $student->attendance_percentage = $attendance->count() ? round($present / $attendance->count() * 100, 1) : 0;
            $student->average_grade = $grades->count()
                ? round($grades->avg(fn ($g) => $g->max_score > 0 ? ($g->score / $g->max_score) * 100 : 0), 1)
                : 0;

            return $student;
        });

        return view('dashboard.course-detail', ['course' => $course, 'students' => $students]);
    }

    public function markAttendance(Request $request, Course $course)
    {
        abort_unless($request->user()->isLecturer() || $request->user()->isAdmin(), 403);

        $data = $request->validate([
            'student_id' => ['required', 'exists:users,id'],
            'session_date' => ['required', 'date'],
            'status' => ['required', 'in:present,absent,excused'],
        ]);

        Attendance::updateOrCreate(
            ['course_id' => $course->id, 'student_id' => $data['student_id'], 'session_date' => $data['session_date']],
            ['status' => $data['status'], 'recorded_by' => $request->user()->id]
        );

        return back()->with('toast', ['type' => 'success', 'message' => 'Attendance recorded.']);
    }

    public function addGrade(Request $request, Course $course)
    {
        abort_unless($request->user()->isLecturer() || $request->user()->isAdmin(), 403);

        $data = $request->validate([
            'student_id' => ['required', 'exists:users,id'],
            'assessment_type' => ['required', 'in:quiz,assignment,participation,exam'],
            'score' => ['required', 'numeric', 'min:0'],
            'max_score' => ['required', 'numeric', 'min:1'],
        ]);

        Grade::create([
            'student_id' => $data['student_id'],
            'course_id' => $course->id,
            'assessment_type' => $data['assessment_type'],
            'score' => $data['score'],
            'max_score' => $data['max_score'],
            'recorded_at' => now(),
        ]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Grade recorded.']);
    }
}
