<?php
namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Http\Controllers\MapFarmController;

class MapInteractionTest extends TestCase
{
 use RefreshDatabase;
 private function farm(User $user,string $name='Live field'): int {return DB::table('farms')->insertGetId(['user_id'=>$user->id,'name'=>$name,'crop_code'=>'BEAN','size_ha'=>2,'latitude'=>-1.94,'longitude'=>30.06,'altitude'=>1500,'district'=>'Gasabo']);}
 private function geometry(): array {return ['type'=>'Polygon','coordinates'=>[[[30.06,-1.94],[30.061,-1.94],[30.061,-1.941],[30.06,-1.941],[30.06,-1.94]]]];}
 private function version(int $farm): string {return MapFarmController::boundaryVersion(DB::table('farms')->find($farm));}
 public function test_live_map_returns_recent_owned_data_and_reflects_new_readings_without_writes(): void {
  $owner=User::factory()->create();$farm=$this->farm($owner);$device=DB::table('devices')->insertGetId(['farm_id'=>$farm,'serial'=>'MAP-LIVE','token_hash'=>str_repeat('a',64)]);
  DB::table('readings')->insert(['farm_id'=>$farm,'device_id'=>$device,'n'=>45,'ph'=>6.2,'latitude'=>-1.94,'longitude'=>30.06,'recorded_at'=>'2026-12-18 12:30:00']);
  DB::table('weather_readings')->insert(['farm_id'=>$farm,'latitude'=>-1.94,'longitude'=>30.06,'temperature_2m'=>22.5,'recorded_at'=>'2026-12-18 10:00:00','fetched_at'=>'2026-12-18 10:01:00','payload'=>'{}']);
  DB::table('farm_logs')->insert(['farm_id'=>$farm,'kind'=>'harvest','item'=>'Beans','quantity_kg'=>80,'event_date'=>'2026-12-18']);
  $this->actingAs($owner)->getJson('/farms/'.$farm.'/map-data')->assertOk()->assertHeader('Cache-Control','max-age=0, must-revalidate, no-cache, no-store, private')
   ->assertJsonPath('farm.district','Gasabo')->assertJsonPath('devices.0.serial','MAP-LIVE')->assertJsonPath('devices.0.reading.n',45)
   ->assertJsonPath('devices.0.reading.weather.temperature_2m',22.5)->assertJsonPath('weather.temperature_2m',22.5)->assertJsonPath('activity.0.item','Beans')
   ->assertJsonPath('reading_count',1)->assertJsonPath('refresh_seconds',10)->assertJsonMissingPath('devices.0.token_hash')->assertJsonMissingPath('farm.user_id');
  DB::table('readings')->insert(['farm_id'=>$farm,'device_id'=>$device,'n'=>51,'recorded_at'=>'2026-12-18 12:31:00']);
  $this->getJson('/farms/'.$farm.'/map-data')->assertOk()->assertJsonPath('devices.0.reading.n',51)->assertJsonPath('reading_count',2);
  $this->assertDatabaseCount('readings',2);$this->assertDatabaseCount('weather_readings',1);
 }
 public function test_map_endpoints_enforce_owner_and_authentication(): void {
  $farm=$this->farm(User::factory()->create());$this->getJson('/farms/'.$farm.'/map-data')->assertUnauthorized();
  $this->actingAs(User::factory()->create())->getJson('/farms/'.$farm.'/map-data')->assertNotFound();
  $this->postJson('/farms/'.$farm.'/boundary',['boundary'=>$this->geometry(),'version'=>$this->version($farm)])->assertNotFound();
 }
 public function test_drawing_saves_without_upi_preserves_pin_and_area_and_detects_conflicts(): void {
  $user=User::factory()->create();$farm=$this->farm($user);$version=$this->version($farm);$this->actingAs($user);
  $saved=$this->postJson('/farms/'.$farm.'/boundary',['boundary'=>$this->geometry(),'version'=>$version,'update_size'=>false])->assertOk()->assertJsonPath('boundary.type','Polygon');
  $this->assertGreaterThan(0,$saved->json('area_m2'));$this->assertDatabaseHas('farms',['id'=>$farm,'upi'=>null,'size_ha'=>2,'latitude'=>-1.94,'longitude'=>30.06]);
  $this->postJson('/farms/'.$farm.'/boundary',['boundary'=>$this->geometry(),'version'=>$version])->assertConflict();
  $new=$this->postJson('/farms/'.$farm.'/boundary',['boundary'=>$this->geometry(),'version'=>$saved->json('version'),'update_size'=>true])->assertOk();
  $this->assertEqualsWithDelta($new->json('area_m2')/10000,DB::table('farms')->where('id',$farm)->value('size_ha'),0.000001);
 }
 public function test_crossed_polygon_is_rejected_without_changes(): void {
  $user=User::factory()->create();$farm=$this->farm($user);$crossed=['type'=>'Polygon','coordinates'=>[[[30,-2],[30.01,-2.01],[30.01,-2],[30,-2.01],[30,-2]]]];
  $this->actingAs($user)->postJson('/farms/'.$farm.'/boundary',['boundary'=>$crossed,'version'=>$this->version($farm)])->assertUnprocessable();
  $this->assertDatabaseHas('farms',['id'=>$farm,'parcel_boundary'=>null,'size_ha'=>2]);
 }
 public function test_device_move_keeps_history_with_original_farm_and_new_assignment_waits(): void {
  $u=User::factory()->create();$first=$this->farm($u,'First');$second=$this->farm($u,'Second');$device=DB::table('devices')->insertGetId(['farm_id'=>$second,'serial'=>'MOVED-MAP','token_hash'=>str_repeat('b',64),'reading_floor_id'=>1]);
  DB::table('readings')->insert(['id'=>1,'device_id'=>$device,'farm_id'=>$first,'n'=>33,'recorded_at'=>'2026-12-18 12:00:00']);
  $this->actingAs($u)->getJson('/farms/'.$first.'/map-data')->assertOk()->assertJsonPath('devices.0.historical',true)->assertJsonPath('devices.0.reading.n',33);
  $this->getJson('/farms/'.$second.'/map-data')->assertOk()->assertJsonPath('devices.0.historical',false)->assertJsonPath('devices.0.reading',null)->assertJsonPath('reading_count',0);
 }
}
