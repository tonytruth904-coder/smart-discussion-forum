@extends('layouts.guest')
@section('title', 'Platform Rules · Smart Discussion Forum')
@section('content')
    <h1 class="auth-heading">Before you begin</h1>
    <p class="auth-subheading">Please review and accept the community guidelines.</p>

    <div class="rules-box">
        <ul class="rules-list">
            <li>✔ Be respectful to all members.</li>
            <li>✔ No spam or irrelevant content.</li>
            <li>✔ No abusive or offensive language.</li>
            <li>✔ Do not share personal information.</li>
            <li>✔ Use the platform for academic discussions only.</li>
            <li>✔ Violations may lead to warnings or bans.</li>
        </ul>
    </div>

    <form method="POST" action="{{ route('onboard.decide') }}" class="field-row-between" style="margin-top:1.5rem;">
        @csrf
        <button type="submit" name="response" value="DECLINE" class="btn btn-ghost">Decline</button>
        <button type="submit" name="response" value="AGREE" class="btn btn-primary">Agree &amp; Continue</button>
    </form>
@endsection
