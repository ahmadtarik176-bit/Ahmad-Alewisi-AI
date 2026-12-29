@extends('layouts.app')
@section('title','Sign up')
@section('page-class','account-page')
@section('content')
<section class="account-card">
    <div class="account-kicker">GET STARTED</div>
    <h1>Create your account</h1>
    <p class="account-description">Keep your conversations saved and pick up where you left off.</p>
    @include('auth.partials.feedback')
    @unless($registrationEnabled)
        <p class="account-error" role="status">New account registration is currently disabled. Please contact the administrator.</p>
    @endunless
    <form method="post" action="{{ route('register') }}" class="account-form">
        @csrf
        <fieldset class="account-fields" @disabled(!$registrationEnabled)>
        <label>Full name<input name="name" required maxlength="100" autocomplete="name" value="{{ old('name') }}" placeholder="Your name"></label>
        <label>Email address<input type="email" name="email" required autocomplete="email" value="{{ old('email') }}" placeholder="you@example.com"></label>
        <label>Password<input type="password" name="password" required minlength="4" autocomplete="new-password" placeholder="At least 4 characters"></label>
        <label>Confirm password<input type="password" name="password_confirmation" required minlength="4" autocomplete="new-password" placeholder="Repeat your password"></label>
        <button class="account-submit" type="submit">Create account <span>↗</span></button>
        </fieldset>
    </form>
 
    @include('auth.partials.google', ['googleIntent' => 'signup'])
    <p class="account-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
    @include('auth.partials.signature')
</section>
@endsection
