<?php
namespace App\Http\Controllers;
use App\Models\AiSetting;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\UsageLog;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
 public function index(){return view('admin.dashboard',['users'=>User::count(),'conversations'=>Conversation::count(),'messages'=>Message::count(),'requests'=>UsageLog::count(),'usage'=>UsageLog::sum('prompt_tokens')+UsageLog::sum('completion_tokens'),'recent'=>UsageLog::latest()->take(8)->get()]);}
 public function settings(){$keyConfigured=filled(config('services.gemini.key'))||filled(AiSetting::get('gemini_api_key'));$model=AiSetting::get('model',config('ai.model'));if(str_starts_with($model,'gpt-')||in_array($model,['gemini-2.5-flash','gemini-2.5-flash-lite','gemini-2.5-pro'],true))$model=config('ai.model');return view('admin.settings',compact('keyConfigured','model'));}
 public function updateSettings(Request $r)
 {
  $d=$r->validate(['model'=>'required|string|max:100','system_prompt'=>'required|string|max:5000','max_tokens'=>'required|integer|min:64|max:16000','context_messages'=>'required|integer|min:2|max:80','temperature'=>'required|numeric|min:0|max:2','signature_enabled'=>'nullable|boolean','ai_enabled'=>'nullable|boolean','guest_enabled'=>'nullable|boolean','registration_enabled'=>'nullable|boolean','web_search_enabled'=>'nullable|boolean','gemini_api_key'=>'nullable|string|min:20|max:300']);
  $flags=['signature_enabled','ai_enabled','guest_enabled','registration_enabled','web_search_enabled'];
  foreach(['model','system_prompt','max_tokens','context_messages','temperature',...$flags] as $key) {
   AiSetting::updateOrCreate(['key'=>$key],['value'=>in_array($key,$flags,true)?($r->boolean($key)?'1':'0'):$d[$key]??null]);
  }
  if($r->filled('gemini_api_key')) AiSetting::updateOrCreate(['key'=>'gemini_api_key'],['value'=>\Illuminate\Support\Facades\Crypt::encryptString($d['gemini_api_key']),'is_secret'=>true]);
  return back()->with('status',$r->filled('gemini_api_key')?'Settings saved. Gemini API key is stored securely.':'Settings saved.');
 }
 public function users(Request $r){$users=User::when($r->query('q'),fn($q,$s)=>$q->where('name','like','%'.$s.'%')->orWhere('email','like','%'.$s.'%'))->latest()->paginate(25);return view('admin.users',compact('users'));}
 public function toggleBlock(User $user){abort_if($user->is_admin,403);$user->update(['is_blocked'=>!$user->is_blocked]);return back();}
 public function deleteUser(User $user){abort_if($user->is_admin,403);$user->delete();return back();}
 public function conversations(Request $r){$conversations=Conversation::with('user')->withCount('messages')->when($r->query('q'),fn($q,$s)=>$q->where('title','like','%'.$s.'%'))->latest()->paginate(25);return view('admin.conversations',compact('conversations'));}
 public function deleteConversation(Conversation $conversation){$conversation->delete();return back();}
}
