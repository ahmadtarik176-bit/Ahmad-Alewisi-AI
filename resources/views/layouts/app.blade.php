<!doctype html>
<html lang="{{ str_starts_with(app()->getLocale(),'ar')?'ar':'en' }}" dir="{{ str_starts_with(app()->getLocale(),'ar')?'rtl':'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title','Ahmad Alewisi AI — Your Personal AI Assistant')</title>
    <meta name="description" content="A general-purpose AI assistant by Ahmad Alewisi.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Noto+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ui-updates.css') }}">
    <link rel="stylesheet" href="{{ asset('css/account.css') }}">
    <script defer src="{{ asset('js/app.js') }}"></script>
</head>
<body class="@yield('page-class')">
    <header class="topbar">
        <a class="brand" href="{{ route('home') }}"><span class="brand-mark">A</span><span>AHMAD ALEWISI <b>AI</b><small>Your Personal AI Assistant</small></span></a>
        <nav>
            <a href="{{ route('about') }}">About</a>
            <a href="{{ route('chat') }}" class="nav-cta">Open chat <span>↗</span></a>
            @auth
                <a href="{{ route('profile.edit') }}">{{ auth()->user()->name }}</a>
                @if(auth()->user()->is_admin)<a href="{{ route('admin.index') }}">Admin</a>@endif
                <form method="post" action="{{ route('logout') }}" class="inline">@csrf<button class="link-btn">Log out</button></form>
            @else
                <span class="account-nav">
                    <a class="account-signin" href="{{ route('login') }}">Sign in</a>
                    <a class="account-signup" href="{{ route('register') }}">Sign up</a>
                </span>
            @endauth
            <button class="theme-toggle" aria-label="Toggle theme">◐</button>
        </nav>
    </header>
    <main>@yield('content')</main>
    @unless(View::hasSection('chat-page'))
        <footer class="footer">
            <span>© {{ date('Y') }} Ahmad Alewisi AI</span>
            <span>Developed by Eng. Ahmad Tarik Alewisi</span>
            <span><a href="{{ route('privacy') }}">Privacy</a> · <a href="{{ route('terms') }}">Terms</a></span>
        </footer>
    @endunless
    @stack('scripts')
</body>
</html>
