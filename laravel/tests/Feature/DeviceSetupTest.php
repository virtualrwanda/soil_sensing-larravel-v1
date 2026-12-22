<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
class DeviceSetupTest extends TestCase {
 use RefreshDatabase;
 public function test_configuration_heartbeat_settings_and_key_rotation():void {$u=User::factory()->create();$f=DB::table('farms')->insertGetId(['user_id'=>$u->id,'name'=>'Field','crop_code'=>'BEAN','size_ha'=>1,'latitude'=>-2,'longitude'=>30]);$id=DB::table('devices')->insertGetId(['farm_id'=>$f,'serial'=>'SETUP-1','token_hash'=>hash('sha256','key')]);$this->withToken('key')->getJson('/api/device/config?serial=SETUP-1')->assertOk()->assertJsonPath('report_interval_seconds',300)->assertJsonPath('farm.name','Field');$this->postJson('/api/device/heartbeat',['serial'=>'SETUP-1'])->assertOk();$this->assertNotNull(DB::table('devices')->where('id',$id)->value('last_seen_at'));$this->actingAs($u)->post('/devices/'.$id.'/settings',['report_interval_seconds'=>600,'enabled'=>0])->assertRedirect();$this->postJson('/api/readings',['serial'=>'SETUP-1','ph'=>6])->assertUnauthorized();$this->post('/devices/'.$id.'/settings',['report_interval_seconds'=>600,'enabled'=>1])->assertRedirect();$this->post('/devices/'.$id.'/rotate-key')->assertRedirect();$this->withToken('key')->getJson('/api/device/config?serial=SETUP-1')->assertUnauthorized();$this->get('/dashboard/devices')->assertOk()->assertSee('Device endpoints');$this->actingAs(User::factory()->create())->post('/devices/'.$id.'/settings',['report_interval_seconds'=>60,'enabled'=>1])->assertNotFound();}
}
