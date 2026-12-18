<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Support\FarmAnalytics;
class AnalyticsTest extends TestCase {
 use RefreshDatabase;
 public function test_analytics_are_scoped_to_owner_and_preserve_missing_measurements():void {
 $owner=User::factory()->create();$other=User::factory()->create();foreach([[$owner,2,100],[$other,99,9999]] as [$user,$area,$kg]){$id=DB::table('farms')->insertGetId(['user_id'=>$user->id,'name'=>'Field','crop_code'=>'MAIZE','size_ha'=>$area,'latitude'=>-2,'longitude'=>30]);DB::table('farm_logs')->insert(['farm_id'=>$id,'kind'=>'nutrient','item'=>'NPK 17','quantity_kg'=>$kg,'event_date'=>now()->toDateString()]);}
 $a=FarmAnalytics::forUser($owner->id);$this->assertSame(1,$a['stats']['farms']);$this->assertSame(2.0,$a['stats']['area']);$this->assertSame(100.0,$a['stats']['fertilizer']);$this->assertNull($a['stats']['moisture']);$this->assertCount(6,$a['monthly']);$this->assertSame(100.0,$a['monthly']->last()['nutrient']);$this->actingAs($owner)->get('/dashboard/fertilizer')->assertOk()->assertSee('Fertilizer register')->assertSee('NPK 17');
 }
 public function test_guest_sees_landing_and_dashboard_requires_login():void {$this->get('/')->assertOk()->assertSee('Stronger roots.');$this->get('/dashboard')->assertRedirect('/login');}
}
