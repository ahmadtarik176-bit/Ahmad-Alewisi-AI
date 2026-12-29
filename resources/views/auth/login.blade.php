@extends('layouts.app')
@section('title','Sign in')
@section('page-class','account-page')
@section('content')
<section class="account-card">
    <div class="account-kicker">YOUR ACCOUNT</div>
    <h1>Welcome back</h1>
    <p class="account-description">Sign in to continue your conversations.</p>
    @include('auth.partials.feedback')
    <form method="post" action="{{ route('login') }}" class="account-form">
        @csrf
        <label>Email address<input type="email" name="email" required autocomplete="email" value="{{ old('email') }}" placeholder="you@example.com"></label>
        <label>Password<input type="password" name="password" required autocomplete="current-password" placeholder="Enter your password"></label>
        <div class="account-options"><label class="account-check"><input type="checkbox" name="remember" value="1"> Remember me</label><a href="{{ route('password.request') }}">Forgot password?</a></div>
        <button class="account-submit" type="submit">Sign in <span>↗</span></button>
    </form>
    @include('auth.partials.google', ['googleIntent' => 'signin'])
    <p class="account-switch">New here? <a href="{{ route('register') }}">Create an account</a></p>
    @include('auth.partials.signature')
</section>
@endsection
