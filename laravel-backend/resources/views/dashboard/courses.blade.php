@extends('layouts.app')
@section('title', 'Courses')
@section('content')
    <h1 class="page-title">Courses</h1>
    <p class="page-subtitle">Student management: enrollment, attendance, and grades per course.</p>

    <div class="card-grid">
        @forelse ($courses as $c)
            <a href="{{ route('courses.show', $c) }}" class="card list-row-link">
                <div class="card-body">
                    <div class="field-row-between"><h3>{{ $c->course_code }}</h3><span class="badge badge-info">{{ $c->semester }} {{ $c->academic_year }}</span></div>
                    <p class="list-title">{{ $c->course_name }}</p>
                    <p class="list-meta">{{ $c->lecturer->name ?? 'Unassigned' }} · {{ $c->credit_hours }} credit hours</p>
                    <p class="list-meta">{{ $c->enrollments_count }} enrolled · {{ $c->grades_count }} grades recorded</p>
                </div>
            </a>
        @empty
            <p class="empty-state">No courses to show.</p>
        @endforelse
    </div>
@endsection
