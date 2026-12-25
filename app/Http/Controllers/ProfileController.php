<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
class ProfileController extends Controller
{
 public function edit(){return view('auth.profile');}
 public function update(Request $r){$user=$r->user();$data=$r->validate(['name'=>'required|string|max:100','email'=>'required|email|max:255|unique:users,email,'.$user->id,'current_password'=>'nullable|required_with:password|current_password','password'=>'nullable|string|min:4|confirmed']);$user->name=$data['name'];$user->email=$data['email'];if(!empty($data['password']))$user->password=Hash::make($data['password']);$user->save();return back()->with('status','Profile updated.');}
}
