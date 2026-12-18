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
}
