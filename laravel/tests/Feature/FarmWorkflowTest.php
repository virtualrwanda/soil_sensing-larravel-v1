<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
class FarmWorkflowTest extends TestCase {
 use RefreshDatabase;
 public function test_owner_can_register_farm_device_and_ingest_reading():void {
 $u=User::factory()->create();$this->actingAs($u)->post('/farm',['name'=>'Kigali field','crop_code'=>'MAIZE','size_ha'=>2,'latitude'=>-1.9,'longitude'=>30])->assertRedirect();$f=DB::table('farms')->first();
 $response=$this->post('/device',['farm_id'=>$f->id,'serial'=>'RW-001']);$response->assertRedirect();$key=str_replace('Copy this device key now: ','',session('status'));
 $this->withToken($key)->postJson('/api/readings',['serial'=>'RW-001','n'=>45,'ph'=>6.3,'time'=>'2026-12-18T10:00:00+02:00'])->assertCreated()->assertJsonPath('season','A 2027');$this->assertDatabaseHas('readings',['n'=>45,'latitude'=>null,'longitude'=>null,'weather_latitude'=>-1.9,'weather_longitude'=>30,'weather_location_source'=>'registered-farm-at-receipt']);
 $this->post('/log',['farm_id'=>$f->id,'kind'=>'harvest','item'=>'Maize','quantity_kg'=>500,'event_date'=>'2026-12-18'])->assertRedirect();$this->get('/dashboard/farms')->assertOk()->assertSee('Kigali field')->assertSee('500');
 }
 public function test_other_users_cannot_register_devices_on_foreign_farms():void {$owner=User::factory()->create();$id=DB::table('farms')->insertGetId(['user_id'=>$owner->id,'name'=>'Private','crop_code'=>'BEAN','size_ha'=>1,'latitude'=>0,'longitude'=>30]);$this->actingAs(User::factory()->create())->post('/device',['farm_id'=>$id,'serial'=>'ATTACK'])->assertNotFound();}
 public function test_invalid_sensor_credentials_and_values_are_rejected():void {$this->postJson('/api/readings',['serial'=>'unknown'])->assertUnauthorized();$this->postJson('/api/readings',['serial'=>'unknown','ph'=>15])->assertUnprocessable();}
 public function test_season_boundaries():void {foreach(['2026-02-28'=>'A 2026','2026-03-01'=>'B 2026','2026-07-01'=>'C 2026','2026-09-01'=>'A 2027'] as $date=>$expected)$this->assertSame($expected,\App\Support\RwandaSeason::forDate($date));}
 public function test_farmer_can_save_and_edit_administrative_location():void {
 $u=User::factory()->create();$data=['name'=>'Home farm','crop_code'=>'BEAN','size_ha'=>1,'latitude'=>-1.9,'longitude'=>30,'district'=>'Gasabo','sector'=>'Kimironko','cell'=>'Kibagabaga'];
 $this->actingAs($u)->post('/farm',$data)->assertRedirect();$id=DB::table('farms')->value('id');$this->assertDatabaseHas('farms',['id'=>$id,'district'=>'Gasabo','sector'=>'Kimironko','cell'=>'Kibagabaga']);
 $data['cell']='New cell';$this->post('/farms/'.$id.'/edit',$data)->assertRedirect();$this->assertDatabaseHas('farms',['id'=>$id,'cell'=>'New cell']);
 $this->actingAs(User::factory()->create())->post('/farms/'.$id.'/edit',$data)->assertNotFound();
 }
}
