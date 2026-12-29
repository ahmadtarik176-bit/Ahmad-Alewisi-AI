@extends('layouts.app')
@section('title','Choose a new password')
@section('page-class','account-page')
@section('content')
<section class="account-card">
    <div class="account-kicker">ACCOUNT RECOVERY</div>
    <h1>Choose a new password</h1>
    @include('auth.partials.feedback')
    <form method="post" action="{{ route('password.update') }}" class="account-form">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label>Email address<input type="email" name="email" required autocomplete="email" value="{{ old('email',request('email')) }}"></label>
        <label>New password<input type="password" name="password" required minlength="4" autocomplete="new-password"></label>
        <label>Confirm password<input type="password" name="password_confirmation" required minlength="4" autocomplete="new-password"></label>
        <button class="account-submit">Update password</button>
    </form>
    @include('auth.partials.signature')
</section>
@endsection
