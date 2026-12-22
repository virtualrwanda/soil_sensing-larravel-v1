<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
class RemoteTransferTest extends TestCase {
 use RefreshDatabase;
 public function test_pause_blocks_readings_but_preserves_remote_control_and_resume():void {
 $u=User::factory()->create();$f=DB::table('farms')->insertGetId(['user_id'=>$u->id,'name'=>'Remote field','crop_code'=>'BEAN','size_ha'=>1,'latitude'=>-2,'longitude'=>30]);$d=DB::table('devices')->insertGetId(['farm_id'=>$f,'serial'=>'REMOTE-1','token_hash'=>hash('sha256','key')]);
 $this->actingAs($u)->post('/devices/'.$d.'/transfer',['upload_enabled'=>0])->assertRedirect();
 $this->withToken('key')->getJson('/api/device/config?serial=REMOTE-1')->assertOk()->assertJsonPath('upload_enabled',false)->assertJsonPath('configuration_poll_seconds',30);
 $this->postJson('/api/device/heartbeat',['serial'=>'REMOTE-1'])->assertOk();
 $this->postJson('/api/readings',['serial'=>'REMOTE-1','ph'=>6])->assertStatus(409)->assertJsonPath('upload_paused',true);$this->assertDatabaseCount('readings',0);
 $this->post('/devices/'.$d.'/transfer',['upload_enabled'=>1])->assertRedirect();
 $this->postJson('/api/readings',['serial'=>'REMOTE-1','ph'=>6])->assertCreated();$this->assertDatabaseCount('readings',1);
 $this->get('/dashboard/devices')->assertOk()->assertSee('Pause transfer');
 $this->actingAs(User::factory()->create())->post('/devices/'.$d.'/transfer',['upload_enabled'=>0])->assertNotFound();
 }
}
