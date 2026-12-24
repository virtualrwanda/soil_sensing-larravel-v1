<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Support\OverviewData;
class DeviceReassignmentTest extends TestCase {
 use RefreshDatabase;
 public function test_reassignment_keeps_key_and_old_farm_history():void {
 $u=User::factory()->create();$data=['user_id'=>$u->id,'crop_code'=>'BEAN','size_ha'=>1,'latitude'=>-2,'longitude'=>30];$old=DB::table('farms')->insertGetId($data+['name'=>'Old plot']);$new=DB::table('farms')->insertGetId($data+['name'=>'New plot']);$id=DB::table('devices')->insertGetId(['farm_id'=>$old,'serial'=>'MOVE-1','token_hash'=>hash('sha256','same-key')]);
 $this->withToken('same-key')->postJson('/api/readings',['serial'=>'MOVE-1','ph'=>6])->assertCreated();$before=DB::table('readings')->first();$this->assertSame($old,(int)$before->farm_id);
 $this->actingAs($u)->post('/devices/'.$id.'/reassign',['farm_id'=>$new])->assertRedirect();$this->assertDatabaseHas('devices',['id'=>$id,'farm_id'=>$new,'serial'=>'MOVE-1','token_hash'=>hash('sha256','same-key')]);$this->assertSame($old,(int)DB::table('readings')->where('id',$before->id)->value('farm_id'));
 $this->get('/overview/live?farm_id='.$new)->assertSee('No readings yet');$this->withToken('same-key')->getJson('/api/device/config?serial=MOVE-1')->assertOk()->assertJsonPath('farm.name','New plot');$this->postJson('/api/readings',['serial'=>'MOVE-1','ph'=>7])->assertCreated();$this->assertSame(1,OverviewData::forUser($u->id,$old)['count']);$this->assertSame(1,OverviewData::forUser($u->id,$new)['count']);
 $table=$this->getJson('/datasets/table?search[value]=Old%20plot')->assertOk()->assertJsonPath('recordsFiltered',1);$this->getJson('/datasets/table?search[value]=New%20plot')->assertJsonPath('recordsFiltered',1);$this->assertDatabaseCount('device_assignments',2);
 $this->post('/devices/'.$id.'/reassign',['farm_id'=>$old])->assertRedirect();$this->get('/overview/live?farm_id='.$old)->assertSee('No readings yet');$this->assertSame(1,OverviewData::forUser($u->id,$old)['count']);
 $foreign=DB::table('farms')->insertGetId(array_merge($data,['user_id'=>User::factory()->create()->id,'name'=>'Not owned']));$this->post('/devices/'.$id.'/reassign',['farm_id'=>$foreign])->assertNotFound();
 }
}
