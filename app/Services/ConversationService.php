<?php
namespace App\Services;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\UsageLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ConversationService
{
    public function claimGuestConversations(\App\Models\User $user): void
    {
        $token=request()->session()->pull('guest_token');
        if (is_string($token) && strlen($token)===64) {
            Conversation::whereNull('user_id')->where('guest_token',$token)
                ->update(['user_id'=>$user->id,'guest_token'=>null]);
        }
    }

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
    public function context(Conversation $conversation, ?int $beforeId = null): array
    {
        $limit=(int)\App\Models\AiSetting::get('context_messages',20);
        $messages=$conversation->messages()->when($beforeId,fn($q)=>$q->where('id','<',$beforeId))
            ->whereNull('grounded_at')->reorder('id','desc')->take(max(2,min(80,$limit)))->get();
        // Bound media sent on every turn, prioritizing the most recent attachments.
        $budget=10*1024*1024;
        $context=[];
        foreach ($messages as $message) {
            $parts=[];
            if ($message->role==='user') {
                foreach ($message->attachments()->select('id','message_id','name','mime','size')->orderBy('id')->get() as $attachment) {
                    if ($attachment->size > $budget) continue;
                    $data=$message->attachments()->whereKey($attachment->id)->value('data_base64');
                    if (!is_string($data)) continue;
                    $parts[]=['inlineData'=>['mimeType'=>$attachment->mime,'data'=>$data]];
                    $budget-=$attachment->size;
                }
            }
            $context[]=['role'=>$message->role,'content'=>$message->content,'media'=>$parts];
        }
        return array_reverse($context);
    }
    public function track(Conversation $conversation, array $result): void
    {
        UsageLog::create(['user_id'=>$conversation->user_id,'conversation_id'=>$conversation->id,'model'=>$result['model']??null,'prompt_tokens'=>$result['prompt_tokens']??null,'completion_tokens'=>$result['completion_tokens']??null,'status'=>'success']);
    }
}
