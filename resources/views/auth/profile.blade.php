@extends('layouts.app')
@section('title','Your profile')
@section('page-class','account-page')
@section('content')
<section class="account-card">
    <div class="account-kicker">ACCOUNT</div>
    <h1>Your profile</h1>
    @include('auth.partials.feedback')
    <form method="post" action="{{ route('profile.update') }}" class="account-form">
        @csrf @method('PUT')
        <label>Name<input name="name" value="{{ old('name',auth()->user()->name) }}" required></label>
        <label>Email<input type="email" name="email" value="{{ old('email',auth()->user()->email) }}" required></label>
        <div class="account-divider"><span>Change password</span></div>
        <label>Current password<input type="password" name="current_password" autocomplete="current-password"></label>
        <label>New password<input type="password" name="password" minlength="4" autocomplete="new-password"></label>
        <label>Confirm new password<input type="password" name="password_confirmation" minlength="4" autocomplete="new-password"></label>
        <button class="account-submit">Save profile</button>
    </form>
    @unless(auth()->user()->google_id)
        <div class="account-divider"><span>Connected accounts</span></div>
        <form method="post" action="{{ route('google.link') }}">@csrf<button class="account-google" type="submit">Connect Google account</button></form>
    @endunless
    @include('auth.partials.signature')
</section>
@endsection
