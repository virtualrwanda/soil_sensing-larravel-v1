<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Http};
use App\Models\User;
use App\Support\{HistoricalWeather,ReadingWeather};
class HistoricalWeatherTest extends TestCase {
 use RefreshDatabase;
 private function reading(): object {
  $farm=DB::table('farms')->insertGetId(['user_id'=>User::factory()->create()->id,'name'=>'History','crop_code'=>'BEAN','size_ha'=>1,'latitude'=>1,'longitude'=>2]);
  return (object)['id'=>1,'farm_id'=>$farm,'latitude'=>-1.94,'longitude'=>30.06,'recorded_at'=>'2026-12-18 02:30:00'];
 }
 private function response(): array {return ['utc_offset_seconds'=>0,'latitude'=>-1.95,'longitude'=>30.1,'hourly_units'=>['temperature_2m'=>'°C','relative_humidity_2m'=>'%','precipitation'=>'mm','wind_speed_10m'=>'km/h'],'hourly'=>['time'=>['2026-12-18T00:00'],'temperature_2m'=>[22.5],'relative_humidity_2m'=>[70],'precipitation'=>[0],'wind_speed_10m'=>[6]]];}
 public function test_saved_coordinates_utc_hour_and_idempotence(): void {
  $this->travelTo(now()->setDate(2026,12,29));$r=$this->reading();Http::fake(['*'=>Http::response($this->response())]);
  $this->assertSame(1,HistoricalWeather::repair($r));$this->assertSame(0,HistoricalWeather::repair($r));$this->assertDatabaseCount('weather_readings',1);
  $weather=ReadingWeather::find($r,(object)['id'=>$r->farm_id]);$this->assertEquals(22.5,$weather->temperature_2m);$this->assertSame('open-meteo-reanalysis',$weather->source);$this->assertEquals($weather,ReadingWeather::fromHistory($r,(object)['id'=>$r->farm_id],DB::table('weather_readings')->get()));
  Http::assertSent(fn($request)=>str_contains($request->url(),'archive-api.open-meteo.com')&&$request['latitude']==-1.94&&$request['longitude']==30.06&&$request['start_date']==='2026-12-18'&&$request['timezone']==='GMT');
  $r->recorded_at='2026-12-18 03:00:00';$this->assertNull(ReadingWeather::find($r,(object)['id'=>$r->farm_id]));
 }
 public function test_repairs_only_missing_values(): void {
  $this->travelTo(now()->setDate(2026,12,29));$r=$this->reading();DB::table('weather_readings')->insert(['farm_id'=>$r->farm_id,'latitude'=>$r->latitude,'longitude'=>$r->longitude,'recorded_at'=>'2026-12-18 00:00:00','fetched_at'=>'2026-12-18 00:05:00','source'=>'open-meteo','temperature_2m'=>19,'payload'=>'{}']);
  Http::fake(['*'=>Http::response($this->response())]);HistoricalWeather::repair($r);$this->assertDatabaseHas('weather_readings',['temperature_2m'=>19,'relative_humidity_2m'=>70,'source'=>'open-meteo-mixed']);
 }
 public function test_rejects_wrong_units_and_missing_gps(): void {
  $r=$this->reading();$data=$this->response();$data['hourly_units']['temperature_2m']='°F';Http::fake(['*'=>Http::response($data)]);
  try{HistoricalWeather::repair($r);$this->fail('Bad units accepted');}catch(\RuntimeException $e){$this->assertDatabaseCount('weather_readings',0);}
  Http::fake();$r->latitude=null;try{HistoricalWeather::repair($r);$this->fail('Missing GPS accepted');}catch(\InvalidArgumentException $e){Http::assertNothingSent();}
 }
}

