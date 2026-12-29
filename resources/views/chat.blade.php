@extends('layouts.app')
@section('title','Chat — Ahmad Alewisi AI')
@section('page-class','chat-page')
@section('chat-page','1')
@section('content')
<div class="chat-shell" data-assistant-avatar="{{ asset('images/ahmad-avatar-crop.jpg') }}">
    <aside class="chat-sidebar">
        <a class="button primary full" href="{{ route('chat') }}">＋ <span>New conversation</span></a>
        <div class="side-label">RECENT CONVERSATIONS</div>
        <div class="conversation-list">
            @forelse($conversations as $c)
                <div class="conversation-link {{ $active?->id === $c->id ? 'active' : '' }}">
                    <a href="{{ route('chat',['c'=>$c->id]) }}"><span>◌</span> <span class="conv-title">{{ $c->title }}</span></a>
                    <form method="post" action="{{ route('chat.delete',$c) }}" onsubmit="return confirm('Delete this conversation?')">
                        @csrf @method('DELETE')<button aria-label="Delete conversation">×</button>
                    </form>
                </div>
            @empty
                <div class="empty-side">Your conversations will appear here.</div>
            @endforelse
        </div>
        <div class="side-bottom">
            <div class="creator-mini"><span class="creator-avatar">@include('partials.assistant-avatar')</span><div>AHMAD ALEWISI AI<small>Independent AI assistant</small></div></div>
            <div class="chat-legal"><span>© {{ date('Y') }} Ahmad Alewisi AI</span><span><a href="{{ route('privacy') }}">Privacy</a> · <a href="{{ route('terms') }}">Terms</a></span></div>
        </div>
    </aside>
    <section class="chat-main">
        <div class="chat-top">
            <div><div class="chat-status"><span class="dot-green"></span> AI ASSISTANT</div><h1>{{ $active?->title ?? 'What can I help you with?' }}</h1></div>
            <div class="chat-actions">
                @if($active)
                    <button class="chat-action" data-rename data-url="{{ route('chat.rename',$active) }}">Rename</button>
                    <button class="chat-action" data-regenerate data-url="{{ route('chat.regenerate',$active) }}">Regenerate</button>
                @endif
                <span class="model-chip">✦ <span>Ahmad Alewisi AI</span></span>
            </div>
        </div>
        <div class="messages" id="messages">
            @if($active)
                @php($firstAssistantId = $active->messages->firstWhere('role','assistant')?->id)
                @foreach($active->messages as $m)
                    <div class="message-row {{ $m->role === 'user' ? 'user-row' : 'ai-row' }}">
                        <div class="message-avatar {{ $m->role === 'user' ? '' : 'assistant-avatar' }}">@if($m->role === 'user') You @else @include('partials.assistant-avatar') @endif</div>
                        <div class="message-content">
                            <div class="message-label">{{ $m->role === 'user' ? 'YOU' : 'AHMAD ALEWISI AI' }}</div>
                            @if($m->role === 'user' && $m->attachments->isNotEmpty())
                                <div class="message-attachments">@foreach($m->attachments as $attachment)<span>{{ $attachment->name }}</span>@endforeach</div>
                            @endif
                            @if($m->grounded_at)
                                <div class="message-text" data-content>Refresh this answer to retrieve its web sources.</div>
                                <button class="copy-btn" data-refresh-sources data-url="{{ route('chat.refresh-sources',[$active,$m->id]) }}">Refresh answer & sources</button>
                            @else
                                <div class="message-text" data-content>{{ $m->id === $firstAssistantId ? \App\Support\ChatResponseText::withoutIntroAttribution($m->content) : $m->content }}</div>
                            @endif
                            @if($m->role === 'assistant' && !$m->grounded_at)
                                <button class="copy-btn" data-copy>▢ Copy</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            @else
                <div class="welcome-panel"><div class="welcome-orb assistant-avatar">@include('partials.assistant-avatar')</div><div class="eyebrow">YOUR PERSONAL AI ASSISTANT</div>
                    <h2>What’s on your mind?</h2><p>Ask a question, explore an idea, or tell me what you’re working on.</p>
                    <div class="suggestions"><button>Explain a complex idea simply</button><button>Help me plan a project</button><button>Translate a phrase to Arabic</button></div>
                </div>
            @endif
        </div>
        <div class="composer-wrap">
            <div class="typing hidden" id="typing" role="status"><span></span><span></span><span></span> Ahmad Alewisi Thinking</div>
            <form id="chat-form" class="composer" data-endpoint="{{ route('chat.send') }}" data-conversation="{{ $active?->id }}">
                <textarea id="chat-input" name="message" rows="1" maxlength="12000" placeholder="Message Ahmad Alewisi AI…"></textarea>
                <button class="send-btn" type="submit" aria-label="Send message">↑</button>
                <div class="attachment-controls">
                    <button type="button" class="attach-btn" id="attach-button" aria-label="Attach files">＋ Attach files</button>
                    <input type="file" id="attachment-input" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt" multiple hidden>
                    <span class="attachment-hint">Up to 3 files · 5 MB each · 10 MB total</span>
                </div>
                <div id="attachment-list" class="message-attachments" aria-live="polite"></div>
                <div id="attachment-error" class="attachment-error" role="alert" hidden></div>
                <div class="composer-tools"><span>↵ Enter to send · Shift + ↵ for a new line</span><span>AI can make mistakes. Check important information.</span></div>
            </form>
        </div>
        <div class="chat-mobile-brand">
            <div>AHMAD ALEWISI AI<small>Independent AI assistant</small></div>
            <div class="chat-legal"><span>© {{ date('Y') }} Ahmad Alewisi AI</span><span><a href="{{ route('privacy') }}">Privacy</a> · <a href="{{ route('terms') }}">Terms</a></span></div>
        </div>
    </section>
</div>
@endsection
@push('scripts')
    <link rel="stylesheet" href="{{ asset('css/avatars.css') }}">
    <link rel="stylesheet" href="{{ asset('css/attachments.css') }}">
    <link rel="stylesheet" href="{{ asset('css/code-blocks.css') }}">
    <link rel="stylesheet" href="{{ asset('css/grounding.css') }}">
@endpush
