<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
class AccountController extends Controller {
 private function details(Request $r,?User $user=null):array {
 $r->merge(['email'=>strtolower(trim($r->input('email','')))]);
 return $r->validate(['name'=>'required|string|max:150','email'=>['required','email','max:190',Rule::unique('users')->ignore($user?->id)],'password'=>($user?'nullable':'required').'|string|min:10|confirmed']);
 }
 public function profile(Request $r){$r->validate(['current_password'=>'required|current_password']);$user=$r->user();$v=$this->details($r,$user);if(empty($v['password']))unset($v['password']);if($v['email']!==$user->email)$user->email_verified_at=null;$user->fill($v)->save();$r->session()->regenerate();return back()->with('status','Your account details have been updated.');}
 public function create(Request $r){abort_unless($r->user()->is_admin,403);$v=$this->details($r);User::create($v);return back()->with('status','User account created. The user can sign in and register their own farms.');}
 public function update(Request $r,User $user){abort_unless($r->user()->is_admin,403);if($r->user()->id===$user->id)return $this->profile($r);$v=$this->details($r,$user);if(empty($v['password']))unset($v['password']);if($v['email']!==$user->email)$user->email_verified_at=null;$user->fill($v)->save();return back()->with('status','User account updated. Farm ownership remains unchanged.');}
}
