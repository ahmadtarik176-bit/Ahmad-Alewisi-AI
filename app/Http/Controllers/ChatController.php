<?php
namespace App\Http\Controllers;
use App\Models\AiSetting;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\UsageLog;
use App\Services\AIService;
use App\Services\ConversationService;
use App\Support\ChatResponseText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ChatController extends Controller
{
    public function index(Request $request, ConversationService $service)
    {
        $token=$request->session()->get('guest_token');
        $conversations=Conversation::query()->when($request->user(),fn($q)=>$q->where('user_id',$request->user()->id),fn($q)=>$q->whereNull('user_id')->where('guest_token',$token))->with(['messages.attachments:id,message_id,name,mime,size'])->latest('updated_at')->get();
        $active=null;
        if ($id=$request->query('c')) { $active=$conversations->firstWhere('id',(int)$id); abort_unless($active,404); }
        return view('chat',compact('conversations','active'));
    }
    public function send(Request $request, AIService $ai, ConversationService $service)
    {
        $request->validate([
            'message'=>'required_without:attachments|nullable|string|max:12000',
            'conversation_id'=>'nullable|integer',
            'attachments'=>'nullable|array|max:3',
            'attachments.*'=>'required|file|mimes:jpg,jpeg,png,webp,pdf,txt|mimetypes:image/jpeg,image/png,image/webp,application/pdf,text/plain|max:5120',
        ]);
        $files=$request->file('attachments',[]);
        if (array_sum(array_map(fn($file)=>$file->getSize(),$files))>10*1024*1024) {
            throw ValidationException::withMessages(['attachments'=>'Attachments must total 10 MB or less.']);
        }
        $message=trim((string)$request->input('message','')) ?: 'Please review the attached files.';
        if (!AiSetting::get('ai_enabled',true)) return response()->json(['error'=>'AI chat is temporarily disabled.'],503);
        $conversation=$request->filled('conversation_id')?Conversation::findOrFail($request->integer('conversation_id')):$service->create($message);
        abort_unless($service->owned($conversation),404);
        $user= $request->user();
        if ($user && $user->is_blocked) return response()->json(['error'=>'This account is currently unavailable.'],403);
        if (!$request->user() && !AiSetting::get('guest_enabled',true)) return response()->json(['error'=>'Guest chat is disabled. Please sign in.'],403);
        if ($user && $user->daily_limit && UsageLog::where('user_id',$user->id)->whereDate('created_at',today())->where('status','success')->count()>=$user->daily_limit) return response()->json(['error'=>'Daily usage limit reached.'],429);
        $answer=null;
        try {
            DB::transaction(function() use($files,$message,$conversation,$service,$ai,&$answer) {
                $userMessage=$conversation->messages()->create(['role'=>'user','content'=>$message]);
                foreach ($files as $file) {
                    $name=mb_substr(preg_replace('/[\x00-\x1F\x7F]/u','',basename(str_replace('\\','/',$file->getClientOriginalName()))),0,200);
                    $userMessage->attachments()->create(['name'=>$name,'mime'=>$file->getMimeType(),'size'=>$file->getSize(),'data_base64'=>base64_encode(file_get_contents($file->getRealPath()))]);
                }
                $answer=$ai->reply($service->context($conversation));
                if (!$conversation->messages()->where('role','assistant')->exists()) {
                    $answer['content']=ChatResponseText::withoutIntroAttribution($answer['content']);
                }
                $conversation->messages()->create(['role'=>'assistant','content'=>($answer['grounded']??false)?'Refresh this answer to retrieve its web sources.':$answer['content'],'prompt_tokens'=>$answer['prompt_tokens'],'completion_tokens'=>$answer['completion_tokens'],'grounded_at'=>($answer['grounded']??false)?now():null]);
                $conversation->touch(); $service->track($conversation,$answer);
            });
        } catch (Throwable $e) {
            UsageLog::create(['user_id'=>$user?->id,'conversation_id'=>$conversation->id,'status'=>'error','error_code'=>class_basename($e)]);
            report($e);
            return response()->json(['error'=>$e instanceof \RuntimeException?$e->getMessage():'The response could not be completed. Please try again.','conversation_id'=>$conversation->id],503);
        }
        return response()->json(['content'=>$answer['content'],'conversation_id'=>$conversation->id,'title'=>$conversation->title,'sources'=>$answer['sources']??[],'search_html'=>$answer['search_html']??null]);
    }
    public function rename(Request $request, Conversation $conversation, ConversationService $service) { abort_unless($service->owned($conversation),404); $data=$request->validate(['title'=>'required|string|max:100']); $conversation->update($data); return back(); }
    public function delete(Conversation $conversation, ConversationService $service) { abort_unless($service->owned($conversation),404); $conversation->delete(); return redirect()->route('chat'); }
    public function regenerate(Conversation $conversation, Request $request, AIService $ai, ConversationService $service)
    {
        abort_unless($service->owned($conversation),404);
        $last=$conversation->messages()->where('role','assistant')->latest('id')->first(); if(!$last) return response()->json(['error'=>'There is no response to regenerate.'],422);
        return $this->refreshMessage($conversation, $last, $ai, $service);
    }

    public function refreshSources(Conversation $conversation, int $message, AIService $ai, ConversationService $service)
    {
        abort_unless($service->owned($conversation),404);
        $target=$conversation->messages()->where('role','assistant')->whereNotNull('grounded_at')->findOrFail($message);
        return $this->refreshMessage($conversation, $target, $ai, $service);
    }

    private function refreshMessage(Conversation $conversation, Message $last, AIService $ai, ConversationService $service)
    {
        $user=request()->user();
        if (!AiSetting::get('ai_enabled',true)) return response()->json(['error'=>'AI chat is temporarily disabled.'],503);
        if (($user && $user->is_blocked) || (!$user && !AiSetting::get('guest_enabled',true))) return response()->json(['error'=>'This account is currently unavailable.'],403);
        if ($user && $user->daily_limit && UsageLog::where('user_id',$user->id)->whereDate('created_at',today())->where('status','success')->count()>=$user->daily_limit) return response()->json(['error'=>'Daily usage limit reached.'],429);
        try { $ctx=$service->context($conversation,$last->id); $result=$ai->reply($ctx); if (!$conversation->messages()->where('role','assistant')->where('id','<',$last->id)->exists()) $result['content']=ChatResponseText::withoutIntroAttribution($result['content']); $last->update(['content'=>($result['grounded']??false)?'Refresh this answer to retrieve its web sources.':$result['content'],'prompt_tokens'=>$result['prompt_tokens'],'completion_tokens'=>$result['completion_tokens'],'grounded_at'=>($result['grounded']??false)?now():null]); $service->track($conversation,$result); return response()->json(['content'=>$result['content'],'sources'=>$result['sources']??[],'search_html'=>$result['search_html']??null]); }
        catch(Throwable $e) { report($e); return response()->json(['error'=>$e instanceof \RuntimeException?$e->getMessage():'Could not regenerate the response. Please try again.'],503); }
    }
}
