<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
class ParcelTest extends TestCase {
 use RefreshDatabase;
 public function test_parcel_import_preserves_farm_area_and_displays_upi():void {
 $u=User::factory()->create();$id=DB::table('farms')->insertGetId(['user_id'=>$u->id,'name'=>'Parcel farm','crop_code'=>'BEAN','size_ha'=>1,'latitude'=>-1.94,'longitude'=>30.06]);$data=['upi'=>'1/02/09/02/9430','parcel_source'=>'Land record','parcel_area_m2'=>12000,'district'=>'Gasabo','boundary'=>json_encode(['type'=>'Polygon','coordinates'=>[[[30,-2],[30.01,-2],[30.01,-2.01],[30,-2]]]])];
 $this->actingAs($u)->post('/farms/'.$id.'/parcel',$data)->assertRedirect();$this->assertDatabaseHas('farms',['id'=>$id,'upi'=>$data['upi'],'size_ha'=>1,'parcel_area_m2'=>12000]);$this->get('/dashboard/map')->assertOk()->assertSee('1/02/09/02/9430')->assertSee('12,000.00');$this->get('/dashboard/farms')->assertOk()->assertSee('Rwanda land parcels');
 $this->postJson('/farms/'.$id.'/parcel',array_merge($data,['boundary'=>'{"type":"Point","coordinates":[30,-2]}']))->assertUnprocessable();
 $this->actingAs(User::factory()->create())->post('/farms/'.$id.'/parcel',$data)->assertNotFound();
 }
}
