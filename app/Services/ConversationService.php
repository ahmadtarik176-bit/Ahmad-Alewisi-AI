<?php
namespace App\Services;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\UsageLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ConversationService
{
    public function owned(Conversation $conversation): bool
    {
        return Auth::check() ? (int)$conversation->user_id === (int)Auth::id() : (!$conversation->user_id && hash_equals((string)$conversation->guest_token,(string)request()->session()->get('guest_token')));
    }
    public function create(string $firstMessage): Conversation
    {
        if (Auth::check()) return Conversation::create(['user_id'=>Auth::id(),'title'=>Str::limit($firstMessage,60)]);
        $token=request()->session()->get('guest_token');
        if (!$token) { $token=Str::random(64); request()->session()->put('guest_token',$token); }
        return Conversation::create(['guest_token'=>$token,'title'=>Str::limit($firstMessage,60)]);
    }
    public function context(Conversation $conversation): array
    {
        $limit=(int)\App\Models\AiSetting::get('context_messages',20);
        return $conversation->messages()->reorder('id','desc')->take(max(2,min(80,$limit)))->get()->reverse()->reject(fn(Message $m)=>$m->grounded_at !== null)->map(fn(Message $m)=>['role'=>$m->role,'content'=>$m->content])->values()->all();
    }
    public function track(Conversation $conversation, array $result): void
    {
        UsageLog::create(['user_id'=>$conversation->user_id,'conversation_id'=>$conversation->id,'model'=>$result['model']??null,'prompt_tokens'=>$result['prompt_tokens']??null,'completion_tokens'=>$result['completion_tokens']??null,'status'=>'success']);
    }
}
