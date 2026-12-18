<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Http,Cache};
use App\Models\User;
class WeatherTest extends TestCase {
 use RefreshDatabase;
 private function farm($u){return DB::table('farms')->insertGetId(['user_id'=>$u->id,'name'=>'Weather field','crop_code'=>'BEAN','size_ha'=>1,'latitude'=>-1.94,'longitude'=>30.06]);}
 public function test_weather_is_loaded_using_farm_coordinates_and_cached():void {
 Cache::flush();$u=User::factory()->create();$id=$this->farm($u);Http::fake(['api.open-meteo.com/*'=>Http::response(['current'=>['time'=>'2026-12-18T12:00','temperature_2m'=>23],'daily'=>['time'=>['2026-12-18']]])]);
 $this->actingAs($u)->getJson('/farms/'.$id.'/weather')->assertOk()->assertJsonPath('current.temperature_2m',23)->assertJsonPath('timezone','Africa/Kigali');$this->getJson('/farms/'.$id.'/weather')->assertOk();Http::assertSentCount(1);Http::assertSent(fn($r)=>$r['latitude']==-1.94&&$r['longitude']==30.06&&$r['forecast_days']==5);
 $this->get('/dashboard/weather')->assertOk()->assertSee('Weather field')->assertSee('Next five days');$this->get('/dashboard')->assertOk()->assertSee('Weather in your fields');
 }
 public function test_other_users_cannot_access_farm_weather():void {$id=$this->farm(User::factory()->create());Http::fake();$this->actingAs(User::factory()->create())->getJson('/farms/'.$id.'/weather')->assertNotFound();Http::assertNothingSent();}
 public function test_upstream_failure_returns_clear_unavailable_response():void {Cache::flush();$u=User::factory()->create();$id=$this->farm($u);Http::fake(['*'=>Http::response([],500)]);$this->actingAs($u)->getJson('/farms/'.$id.'/weather')->assertStatus(503)->assertJsonStructure(['message']);}
}
