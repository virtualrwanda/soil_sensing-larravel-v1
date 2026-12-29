<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
class DatasetTableTest extends TestCase {
 use RefreshDatabase;
 public function test_table_filters_pages_and_scopes_rows():void {$u=User::factory()->create();foreach([[$u,'Alpha'],[$u,'Beta'],[User::factory()->create(),'Hidden']] as [$owner,$name]){$farm=DB::table('farms')->insertGetId(['user_id'=>$owner->id,'name'=>$name,'crop_code'=>'BEAN','size_ha'=>1,'latitude'=>-2,'longitude'=>30]);$d=DB::table('devices')->insertGetId(['farm_id'=>$farm,'serial'=>$name,'token_hash'=>str_repeat('a',64)]);DB::table('readings')->insert(['device_id'=>$d,'recorded_at'=>'2026-12-18 10:00:00','ph'=>6,'ec'=>1000]);}
 $this->actingAs($u)->getJson('/datasets/table?draw=2&length=1')->assertOk()->assertJsonPath('draw',2)->assertJsonPath('recordsTotal',2)->assertJsonCount(1,'data');$this->getJson('/datasets/table?search[value]=Alpha')->assertOk()->assertJsonPath('recordsFiltered',1)->assertJsonPath('data.0.1','Alpha')->assertJsonPath('data.0.17',1);$this->getJson('/datasets/table?search[value]=Hidden')->assertJsonPath('recordsFiltered',0);$this->getJson('/datasets/table?length=10000')->assertUnprocessable();$this->get('/dashboard/datasets')->assertOk()->assertSee('Dataset table');}
 public function test_table_requires_login():void {$this->getJson('/datasets/table')->assertUnauthorized();}
 public function test_dataset_geography_uses_original_farm_registration_for_table_sorting_and_csv():void {
  $u=User::factory()->create();$base=['user_id'=>$u->id,'crop_code'=>'BEAN','size_ha'=>1];
  $origin=DB::table('farms')->insertGetId($base+['name'=>'Original','latitude'=>-2,'longitude'=>30,'altitude'=>1500]);
  $destination=DB::table('farms')->insertGetId($base+['name'=>'Destination','latitude'=>-3,'longitude'=>31,'altitude'=>null]);
  $device=DB::table('devices')->insertGetId(['farm_id'=>$destination,'serial'=>'MOVED-GEO','token_hash'=>str_repeat('a',64)]);
  $reading=DB::table('readings')->insertGetId(['farm_id'=>$origin,'device_id'=>$device,'latitude'=>0,'longitude'=>0,'altitude'=>20,'recorded_at'=>'2026-12-18 12:30:00']);
  DB::table('readings')->insert(['farm_id'=>$destination,'device_id'=>$device,'latitude'=>9,'longitude'=>9,'altitude'=>40,'recorded_at'=>'2026-12-18 12:31:00']);
  $this->actingAs($u)->getJson('/datasets/table?order[0][column]=13&order[0][dir]=asc')->assertOk()
   ->assertJsonPath('data.0.1','Destination')->assertJsonPath('data.0.13',-3)->assertJsonPath('data.0.14',31)->assertJsonPath('data.0.15',null)
   ->assertJsonPath('data.1.1','Original')->assertJsonPath('data.1.13',-2)->assertJsonPath('data.1.14',30)->assertJsonPath('data.1.15',1500)
   ->assertJsonPath('data.1.30',0)->assertJsonPath('data.1.31',0);
  $csv=$this->get('/datasets/export')->assertOk()->streamedContent();$lines=preg_split('/\r?\n/',trim($csv));$headers=str_getcsv(array_shift($lines));$first=array_combine($headers,str_getcsv($lines[0]));$second=array_combine($headers,str_getcsv($lines[1]));
  $this->assertSame('-2',$first['latitude']);$this->assertSame('30',$first['longitude']);$this->assertSame('1500',$first['altitude']);$this->assertSame('',$second['altitude']);
  $this->assertSame('0',$first['weather_latitude']);$this->assertDatabaseHas('readings',['id'=>$reading,'latitude'=>0,'longitude'=>0,'altitude'=>20]);
 }
}
