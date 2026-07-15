@extends('layouts.guest')
@section('title', 'Reset Password · Smart Discussion Forum')
@section('content')
    <h1 class="auth-heading">Reset Password</h1>
    <p class="auth-subheading">Choose a new password for your account.</p>

    @if ($errors->any())
        <div class="alert alert-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="auth-form">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="field-label">Email</label>
        <input class="field-input" type="email" name="email" value="{{ $email }}" required>
        <label class="field-label">New Password</label>
        <input class="field-input" type="password" name="password" required minlength="8">
        <label class="field-label">Confirm New Password</label>
        <input class="field-input" type="password" name="password_confirmation" required minlength="8">
        <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
    </form>
@endsection
