<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Support\OverviewData;
class DashboardLinesTest extends TestCase {
 use RefreshDatabase;
 public function test_daily_means_preserve_gaps_and_exclude_other_accounts():void {$this->travelTo(now()->setDate(2026,12,18)->setTime(12,0));$u=User::factory()->create();foreach([[$u,20],[$u,40],[User::factory()->create(),999]] as $i=>[$owner,$value]){$f=DB::table('farms')->insertGetId(['user_id'=>$owner->id,'name'=>'Field','crop_code'=>'BEAN','size_ha'=>1,'latitude'=>-2,'longitude'=>30]);$d=DB::table('devices')->insertGetId(['farm_id'=>$f,'serial'=>'L'.$i,'token_hash'=>str_repeat('a',64)]);DB::table('readings')->insert(['device_id'=>$d,'recorded_at'=>now()->format('Y-m-d H:i:s'),'moisture'=>$value]);}$data=OverviewData::forUser($u->id)['lineData'];$this->assertCount(30,$data);$this->assertNull($data[0]['moisture']);$this->assertSame(30.0,$data[29]['moisture']);$this->assertNull($data[29]['ph']);$this->actingAs($u)->get('/dashboard')->assertOk()->assertSee('Soil trends')->assertSee('trend-nutrients')->assertSee('View chart data');}
}
