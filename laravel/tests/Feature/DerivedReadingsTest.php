<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
class DerivedReadingsTest extends TestCase {
 use RefreshDatabase;
 public function test_new_and_existing_readings_receive_calculations():void {
 $u=User::factory()->create();$farm=DB::table('farms')->insertGetId(['user_id'=>$u->id,'name'=>'Test soil','crop_code'=>'BEAN','size_ha'=>1,'latitude'=>-2,'longitude'=>30]);$d=DB::table('devices')->insertGetId(['farm_id'=>$farm,'serial'=>'CHEM-1','token_hash'=>hash('sha256','test-key')]);
 $this->withToken('test-key')->postJson('/api/readings',['serial'=>'CHEM-1','ph'=>6,'p'=>10,'k'=>10,'ec'=>1000])->assertCreated()->assertJsonPath('derived_parameters.ec_ds_m',1)->assertJsonPath('derived_parameters.tds_estimate',null)->assertJsonPath('calculation_version','1.0');
 $row=DB::table('readings')->first();$this->assertSame(1,json_decode($row->derived_parameters,true)['ec_ds_m']);
 $old=DB::table('readings')->insertGetId(['device_id'=>$d,'ph'=>7,'ec'=>500,'recorded_at'=>now()]);$this->artisan('soil:calculate-existing')->assertSuccessful();$this->assertDatabaseHas('readings',['id'=>$old,'ph'=>7,'ec'=>500,'calculation_version'=>'1.0']);$this->assertEquals(0.5,json_decode(DB::table('readings')->where('id',$old)->value('derived_parameters'),true)['ec_ds_m']);$this->artisan('soil:calculate-existing')->expectsOutput('Calculated parameters for 0 existing readings.')->assertSuccessful();
 $this->actingAs($u)->get('/dashboard/farms')->assertOk()->assertSee('H+ activity');
 }
}
