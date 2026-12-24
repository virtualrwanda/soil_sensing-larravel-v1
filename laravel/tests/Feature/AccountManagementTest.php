<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
class AccountManagementTest extends TestCase {
 use RefreshDatabase;
 public function test_admin_creates_and_edits_accounts_without_granting_roles_from_input():void {$admin=User::factory()->create(['is_admin'=>true]);$this->actingAs($admin)->get('/dashboard/users')->assertOk();$this->post('/admin/users',['name'=>'Farmer','email'=>'new@example.com','password'=>'long-password-123','password_confirmation'=>'long-password-123','is_admin'=>1])->assertSessionHasNoErrors();$user=User::where('email','new@example.com')->firstOrFail();$this->assertFalse($user->is_admin);$this->post('/admin/users/'.$user->id,['name'=>'Updated','email'=>'updated@example.com'])->assertSessionHasNoErrors();$this->assertDatabaseHas('users',['id'=>$user->id,'email'=>'updated@example.com']);}
 public function test_users_cannot_manage_other_accounts_or_escalate_privileges():void {$u=User::factory()->create();$other=User::factory()->create();$this->actingAs($u)->get('/dashboard/users')->assertForbidden();$this->post('/admin/users',[])->assertForbidden();$this->post('/admin/users/'.$other->id,[])->assertForbidden();$this->post('/account',['name'=>'Mine','email'=>'mine@example.com','current_password'=>'password','is_admin'=>1])->assertSessionHasNoErrors();$this->assertFalse($u->fresh()->is_admin);$this->post('/account',['name'=>'Mine','email'=>'bad@example.com','current_password'=>'wrong'])->assertSessionHasErrors('current_password');}
 public function test_farm_edits_preserve_ownership():void {$u=User::factory()->create();$other=User::factory()->create();$data=['name'=>'Farm','crop_code'=>'BEAN','size_ha'=>1,'latitude'=>-2,'longitude'=>30];$mine=DB::table('farms')->insertGetId($data+['user_id'=>$u->id]);$foreign=DB::table('farms')->insertGetId($data+['user_id'=>$other->id]);$this->actingAs($u)->post('/farms/'.$mine.'/edit',array_merge($data,['name'=>'Updated','user_id'=>$other->id]))->assertSessionHasNoErrors();$this->assertDatabaseHas('farms',['id'=>$mine,'name'=>'Updated','user_id'=>$u->id]);$this->post('/farms/'.$foreign.'/edit',$data)->assertNotFound();}
}
