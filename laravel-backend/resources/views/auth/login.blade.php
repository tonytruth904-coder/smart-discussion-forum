@extends('layouts.guest')
@section('title', 'Login · Smart Discussion Forum')
@section('content')
    <h1 class="auth-heading">Welcome Back!</h1>
    <p class="auth-subheading">Login to continue to your account</p>

    @if ($errors->any())
        <div class="alert alert-error">
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="auth-form">
        @csrf
        <label class="field-label" for="email">Email</label>
        <input class="field-input" type="email" id="email" name="email" value="{{ old('email') }}" placeholder="Enter your email" required autofocus>

        <label class="field-label" for="password">Password</label>
        <div class="password-wrap">
            <input class="field-input" type="password" id="password" name="password" placeholder="Enter your password" required>
            <button type="button" class="toggle-password" data-target="password">👁</button>
        </div>

        <div class="field-row-between">
            <label class="checkbox-label"><input type="checkbox" name="remember"> Remember me</label>
            <a class="link" href="{{ route('password.request') }}">Forgot Password?</a>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Login →</button>
    </form>

    <p class="auth-footer">Don't have an account? <a class="link" href="{{ route('register') }}">Register here</a></p>
@endsection
