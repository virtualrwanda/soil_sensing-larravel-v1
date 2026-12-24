<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
class LiveOverviewTest extends TestCase {
 use RefreshDatabase;
 public function test_farm_selection_and_live_fragments_are_private_and_current():void {
 $owner=User::factory()->create();$other=User::factory()->create();$ids=[];$devices=[];
 foreach([[$owner,'Alpha field',25],[$owner,'Beta field',65],[$other,'Hidden field',99]] as $i=>[$u,$name,$value]){$ids[$i]=DB::table('farms')->insertGetId(['user_id'=>$u->id,'name'=>$name,'crop_code'=>'BEAN','size_ha'=>$i+1,'latitude'=>-2,'longitude'=>30]);$devices[$i]=DB::table('devices')->insertGetId(['farm_id'=>$ids[$i],'serial'=>'LIVE-'.$i,'token_hash'=>str_repeat('a',64)]);DB::table('readings')->insert(['device_id'=>$devices[$i],'moisture'=>$value,'recorded_at'=>now()->subMinute()]);}
 $this->actingAs($owner)->get('/dashboard?farm_id='.$ids[0])->assertOk()->assertSee('Choose a farm')->assertSee('Latest sensor readings')->assertDontSee('Hidden field');
 DB::enableQueryLog();DB::flushQueryLog();$response=$this->get('/overview/live?farm_id='.$ids[0])->assertOk()->assertDontSee('LIVE-1')->assertDontSee('Hidden field')->assertSee('LIVE-0');$response->assertHeader('Cache-Control','max-age=0, must-revalidate, no-cache, no-store, private');
 $response->assertDontSee('Soil trends')->assertDontSee('Weather in your fields');$queries=collect(DB::getQueryLog());$this->assertSame(1,$queries->filter(fn($q)=>str_contains($q['query'],'readings'))->count());$this->assertSame(0,$queries->filter(fn($q)=>str_contains($q['query'],'farm_logs'))->count());DB::disableQueryLog();
 DB::table('readings')->insert(['device_id'=>$devices[0],'moisture'=>37.25,'recorded_at'=>now()]);$this->get('/overview/live?farm_id='.$ids[0])->assertOk()->assertSee('37.25');
 $this->get('/overview/live?farm_id='.$ids[2])->assertNotFound();$this->get('/dashboard?farm_id='.$ids[2])->assertNotFound();
 $a=\App\Support\FarmAnalytics::forUser($owner->id,$ids[0]);$this->assertSame(1,$a['stats']['farms']);$this->assertSame(1.0,$a['stats']['area']);
 }
 public function test_live_endpoint_requires_login():void {$this->getJson('/overview/live')->assertUnauthorized();}
}
