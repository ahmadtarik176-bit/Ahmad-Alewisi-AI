@extends('layouts.app')
@section('title', 'AI settings')
@section('content')
<section class="admin-wrap">
    <div class="eyebrow">CONFIGURATION</div>
    <h1>AI &amp; website settings</h1>
    <nav class="admin-nav">
        <a href="{{ route('admin.index') }}">Overview</a>
        <a href="{{ route('admin.settings') }}">Settings</a>
        <a href="{{ route('admin.users') }}">Users</a>
        <a href="{{ route('admin.conversations') }}">Conversations</a>
    </nav>
    @if(session('status'))<div class="status">{{ session('status') }}</div>@endif
    @if($errors->any())<p class="error-text">{{ $errors->first() }}</p>@endif

    <form class="admin-form" method="post" action="{{ route('admin.settings') }}">
        @csrf
        @method('PUT')
        <label class="field">Gemini API key (leave blank to keep current)
            <input type="password" name="gemini_api_key" autocomplete="new-password">
        </label>
        <p class="field-hint">{{ $keyConfigured ? 'A Gemini API key is saved securely. The field stays blank to protect it; leave it blank to keep using the saved key.' : 'No Gemini API key is saved yet. Enter your key here.' }}</p>
        <label class="field">Gemini model
            <input name="model" value="{{ $model }}" required>
        </label>
        <label class="field">System prompt
            <textarea name="system_prompt" required>{{ \App\Models\AiSetting::get('system_prompt',config('ai.system_prompt')) }}</textarea>
        </label>
        <label class="field">Maximum response tokens
            <input type="number" name="max_tokens" value="{{ \App\Models\AiSetting::get('max_tokens',config('ai.max_tokens')) }}" min="64" max="16000">
        </label>
        <label class="field">Context messages
            <input type="number" name="context_messages" value="{{ \App\Models\AiSetting::get('context_messages',20) }}" min="2" max="80">
        </label>
        <label class="field">Temperature
            <input type="number" step="0.1" name="temperature" value="{{ \App\Models\AiSetting::get('temperature',0.7) }}" min="0" max="2">
        </label>
        @foreach(['web_search_enabled'=>'Enable Google Search for live information','signature_enabled'=>'Add required response signature','ai_enabled'=>'Enable AI chat','guest_enabled'=>'Enable guest access','registration_enabled'=>'Enable registration'] as $key=>$label)
            <label class="field"><input type="checkbox" name="{{ $key }}" value="1" {{ \App\Models\AiSetting::get($key,true)?'checked':'' }}> {{ $label }}</label>
        @endforeach
        <p class="field-hint">Google Search grounding may require paid API access and incur additional charges.</p>
        <button class="button primary">Save settings</button>
    </form>
</section>
@endsection
