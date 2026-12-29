@extends('layouts.app')
@section('title','Reset password')
@section('page-class','account-page')
@section('content')
<section class="account-card">
    <div class="account-kicker">ACCOUNT RECOVERY</div>
    <h1>Reset your password</h1>
    <p class="account-description">We’ll email a secure reset link if the account exists.</p>
    @include('auth.partials.feedback')
    <form method="post" action="{{ route('password.email') }}" class="account-form">
        @csrf
        <label>Email address<input type="email" name="email" required autocomplete="email" value="{{ old('email') }}"></label>
        <button class="account-submit">Send reset link</button>
    </form>
    <p class="account-switch"><a href="{{ route('login') }}">Back to sign in</a></p>
    @include('auth.partials.signature')
</section>
@endsection
