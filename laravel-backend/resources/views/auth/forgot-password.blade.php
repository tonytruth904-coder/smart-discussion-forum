@extends('layouts.guest')
@section('title', 'Forgot Password · Smart Discussion Forum')
@section('content')
    <h1 class="auth-heading">Forgot Password?</h1>
    <p class="auth-subheading">Enter your email and we'll send you a reset link.</p>

    @if ($errors->any())
        <div class="alert alert-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="auth-form">
        @csrf
        <label class="field-label">Email</label>
        <input class="field-input" type="email" name="email" placeholder="Enter your account email" required autofocus>
        <button type="submit" class="btn btn-primary btn-block">Send Reset Link</button>
    </form>

    <p class="auth-footer"><a class="link" href="{{ route('login') }}">← Back to login</a></p>
@endsection
