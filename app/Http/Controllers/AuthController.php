<?php
namespace App\Http\Controllers;
use App\Models\AiSetting;
use App\Models\User;
use App\Services\ConversationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
 public function loginForm(){return view('auth.login');}
 public function registerForm(){return view('auth.register',['registrationEnabled'=>(bool)AiSetting::get('registration_enabled',true)]);}
 public function login(Request $r, ConversationService $conversations){$d=$r->validate(['email'=>'required|email','password'=>'required|string']);if(!Auth::attempt($d,$r->boolean('remember')))return back()->withErrors(['email'=>'These credentials do not match our records.'])->onlyInput('email');if(Auth::user()->is_blocked){Auth::logout();return back()->withErrors(['email'=>'This account is unavailable.']);}$r->session()->regenerate();$conversations->claimGuestConversations(Auth::user());return redirect()->intended(route('chat'));}
 public function register(Request $r, ConversationService $conversations){if(!AiSetting::get('registration_enabled',true))return redirect()->route('register')->withErrors(['registration'=>'New account registration is currently disabled.']);$d=$r->validate(['name'=>'required|string|max:100','email'=>'required|email|max:255|unique:users','password'=>'required|string|min:4|confirmed']);$u=User::create(['name'=>$d['name'],'email'=>$d['email'],'password'=>Hash::make($d['password'])]);Auth::login($u);$r->session()->regenerate();$conversations->claimGuestConversations($u);return redirect()->route('chat');}
 public function logout(Request $r){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect()->route('home');}
}
