<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Support\ReadingWeather;
class ReadingWeatherTest extends TestCase {
 use RefreshDatabase;
 public function test_weather_matches_location_time_and_is_included_in_sensor_table_and_export():void {
  $u=User::factory()->create();$farm=DB::table('farms')->insertGetId(['user_id'=>$u->id,'name'=>'Weather match','crop_code'=>'BEAN','size_ha'=>1,'latitude'=>-2,'longitude'=>30]);
  $device=DB::table('devices')->insertGetId(['farm_id'=>$farm,'serial'=>'MATCH','token_hash'=>str_repeat('a',64)]);
  $id=DB::table('readings')->insertGetId(['farm_id'=>$farm,'device_id'=>$device,'latitude'=>-2,'longitude'=>30,'recorded_at'=>'2026-12-18 12:30:00']);
  DB::table('weather_readings')->insert(['farm_id'=>$farm,'latitude'=>-2,'longitude'=>30,'recorded_at'=>'2026-12-18 10:00:00','fetched_at'=>'2026-12-18 10:01:00','temperature_2m'=>21.75,'payload'=>'{}']);
  $r=DB::table('readings')->find($id);$f=(object)['id'=>$farm];$this->assertEquals(21.75,ReadingWeather::find($r,$f)->temperature_2m);
  $this->actingAs($u)->getJson('/datasets/table')->assertOk()->assertJsonPath('data.0.24',21.75)->assertJsonPath('data.0.28','2026-12-18 10:00:00');
  $this->get('/dashboard/sensors')->assertOk()->assertSee('Weather air')->assertSee('21.75');
  $csv=$this->get('/datasets/export')->assertOk()->streamedContent();$this->assertStringContainsString('weather_air_temperature_c',$csv);$this->assertStringContainsString('21.75',$csv);
  $r->longitude=31;$this->assertNull(ReadingWeather::find($r,$f));$r->longitude=30;$r->recorded_at='2026-12-18 13:30:00';$this->assertNull(ReadingWeather::find($r,$f));
  $r->recorded_at='2026-12-18 11:30:00';$this->assertNull(ReadingWeather::find($r,$f));$r->latitude=null;$this->assertNull(ReadingWeather::find($r,$f));
 }
}
