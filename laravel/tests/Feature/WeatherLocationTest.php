<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Support\{ReadingWeather,WeatherLocations};
class WeatherLocationTest extends TestCase {
 use RefreshDatabase;
 public function test_registered_location_is_separate_stable_and_uses_original_farm(): void {
  $u=User::factory()->create();$base=['user_id'=>$u->id,'name'=>'Origin','crop_code'=>'BEAN','size_ha'=>1,'latitude'=>-2,'longitude'=>30];
  $farm=DB::table('farms')->insertGetId($base);$base['longitude']=31;$other=DB::table('farms')->insertGetId($base);
  $device=DB::table('devices')->insertGetId(['farm_id'=>$other,'serial'=>'MOVED','token_hash'=>str_repeat('a',64)]);
  $id=DB::table('readings')->insertGetId(['farm_id'=>$farm,'device_id'=>$device,'latitude'=>null,'longitude'=>null,'recorded_at'=>'2026-12-18 12:30:00']);
  $this->assertSame(1,WeatherLocations::snapshotRegisteredFarms());$row=DB::table('readings')->find($id);
  $this->assertNull($row->latitude);$this->assertNull($row->longitude);$this->assertEquals([-2,30,'registered-farm-unverified-history'],ReadingWeather::location($row));
  DB::table('farms')->where('id',$farm)->update(['longitude'=>32]);$this->assertSame(0,WeatherLocations::snapshotRegisteredFarms());
  DB::table('weather_readings')->insert(['farm_id'=>$farm,'latitude'=>-2,'longitude'=>30,'recorded_at'=>'2026-12-18 10:00:00','fetched_at'=>'2026-12-18 10:01:00','temperature_2m'=>24,'payload'=>'{}']);
  $this->assertEquals(24,ReadingWeather::find($row,(object)['id'=>$farm])->temperature_2m);
  $this->actingAs($u)->getJson('/datasets/table')->assertOk()->assertJsonPath('data.0.24',24)->assertJsonPath('data.0.31',30)->assertJsonPath('data.0.32','registered-farm-unverified-history');
 }
 public function test_location_pairs_are_never_mixed(): void {
  $row=(object)['latitude'=>1,'longitude'=>null,'weather_latitude'=>-2,'weather_longitude'=>30,'weather_location_source'=>'registered-farm-at-receipt'];
  $this->assertEquals([-2,30,'registered-farm-at-receipt'],ReadingWeather::location($row));
  $row->longitude=31;$this->assertEquals([1,31,'reading-gps'],ReadingWeather::location($row));
 }
}
