@extends('layouts.app')
@section('title','About — Ahmad Alewisi AI')
@section('content')
<section class="legal-page">
    <div class="eyebrow">ABOUT THE PLATFORM</div>
    <h1>Clearer ideas.<br><em>Faster results.</em></h1>
    <p>Ahmad Alewisi AI is built to be your everyday partner for problem solving, writing, coding, and continuous learning—with seamless, natural support for both Arabic and English.</p>
    <p>The platform operates completely independently to serve everyone.</p>
    <div class="creator-card">
        <div class="about-symbol">A<span>.</span></div>
        <p>Created and developed by<br><strong>Eng. Ahmad Tarik Alewisi</strong></p>
    </div>
    <a class="button primary" href="{{ route('chat') }}">Start chatting ↗</a>
</section>
@endsection
