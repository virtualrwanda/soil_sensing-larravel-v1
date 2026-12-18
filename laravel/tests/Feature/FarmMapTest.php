<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
class FarmMapTest extends TestCase {
 use RefreshDatabase;
 public function test_map_shows_only_owned_farms_and_escapes_names():void {
 $owner=User::factory()->create();$other=User::factory()->create();foreach([[$owner,'My <field>'],[$other,'Private neighbour']] as [$u,$name])DB::table('farms')->insert(['user_id'=>$u->id,'name'=>$name,'crop_code'=>'MAIZE','size_ha'=>2,'latitude'=>-1.94,'longitude'=>30.06]);
 $this->actingAs($owner)->get('/dashboard/map')->assertOk()->assertSee('farm-map')->assertSee('My &lt;field&gt;',false)->assertSee('data-lat="-1.94"',false)->assertDontSee('Private neighbour')->assertSee(url('/dashboard/map'),false);
 }
 public function test_map_requires_login_and_handles_no_farms():void {$this->get('/dashboard/map')->assertRedirect('/login');$this->actingAs(User::factory()->create())->get('/dashboard/map')->assertOk()->assertSee('Your map is ready for its first farm');}
}
