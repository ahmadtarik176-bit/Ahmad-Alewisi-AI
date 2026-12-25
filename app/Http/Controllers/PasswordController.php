<?php
namespace App\Http\Controllers;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
class PasswordController extends Controller
{
 public function requestForm(){return view('auth.forgot-password');}
 public function send(Request $r){$r->validate(['email'=>'required|email']);$status=Password::sendResetLink($r->only('email'));return $status===Password::RESET_LINK_SENT?back()->with('status',__($status)):back()->withErrors(['email'=>__($status)]);}
 public function resetForm(string $token){return view('auth.reset-password',['token'=>$token]);}
 public function reset(Request $r){$d=$r->validate(['token'=>'required','email'=>'required|email','password'=>'required|min:4|confirmed']);$status=Password::reset($d,function($user,$password){$user->forceFill(['password'=>Hash::make($password),'remember_token'=>Str::random(60)])->save();event(new PasswordReset($user));});return $status===Password::PASSWORD_RESET?redirect()->route('login')->with('status',__($status)):back()->withErrors(['email'=>__($status)]);}
}
