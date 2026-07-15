@extends('layouts.guest')
@section('title', 'Create an Account · Smart Discussion Forum')
@section('content')
    <h1 class="auth-heading">Create an Account</h1>
    <p class="auth-subheading">Join the Smart Discussion Forum</p>

    @if ($errors->any())
        <div class="alert alert-error">
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" class="auth-form">
        @csrf
        <label class="field-label">Full Name</label>
        <input class="field-input" type="text" name="name" value="{{ old('name') }}" placeholder="Enter your full name" required>

        <label class="field-label">Email Address</label>
        <input class="field-input" type="email" name="email" value="{{ old('email') }}" placeholder="Enter your email" required>

        <label class="field-label">Username</label>
        <input class="field-input" type="text" name="username" value="{{ old('username') }}" placeholder="Choose a username" required>

        <label class="field-label">Role</label>
        <select class="field-input" name="role" required>
            <option value="student" selected>Student</option>
            <option value="lecturer">Lecturer</option>
            <option value="admin">Administrator</option>
        </select>

        <label class="field-label">Password</label>
        <input class="field-input" type="password" name="password" placeholder="Create a password" required minlength="8">

        <label class="field-label">Confirm Password</label>
        <input class="field-input" type="password" name="password_confirmation" placeholder="Confirm your password" required minlength="8">

        <div class="rules-box">
            <p class="rules-title">Platform Rules</p>
            <ul class="rules-list">
                <li>✔ Be respectful to all members.</li>
                <li>✔ No spam or irrelevant content.</li>
                <li>✔ No abusive or offensive language.</li>
                <li>✔ Do not share personal information.</li>
                <li>✔ Use the platform for academic discussions.</li>
                <li>✔ Violations may lead to warnings or bans.</li>
            </ul>
            <label class="checkbox-label"><input type="checkbox" name="agree_rules" value="1" required> I agree to the platform rules and terms</label>
        </div>

        <div class="field-row-between">
            <a href="{{ route('login') }}" class="btn btn-ghost">Decline</a>
            <button type="submit" class="btn btn-primary">Register</button>
        </div>
    </form>

    <p class="auth-footer">Already have an account? <a class="link" href="{{ route('login') }}">Login here</a></p>
@endsection
