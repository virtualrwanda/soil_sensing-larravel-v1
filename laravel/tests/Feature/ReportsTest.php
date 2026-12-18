<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
class ReportsTest extends TestCase {
 use RefreshDatabase;
 public function test_reports_and_csv_are_filtered_and_owner_scoped():void {
 $u=User::factory()->create();$other=User::factory()->create();foreach([[$u,'My field',10],[$other,'Hidden field',999]] as [$owner,$name,$kg]){$id=DB::table('farms')->insertGetId(['user_id'=>$owner->id,'name'=>$name,'crop_code'=>'BEAN','size_ha'=>1,'latitude'=>-2,'longitude'=>30]);DB::table('farm_logs')->insert(['farm_id'=>$id,'kind'=>'harvest','item'=>'=UNSAFE()','quantity_kg'=>$kg,'event_date'=>'2026-12-01']);}
 $this->actingAs($u)->get('/dashboard/reports?from=2026-12-01&to=2026-12-31')->assertOk()->assertSee('My field')->assertDontSee('Hidden field')->assertSee('10.00');
 $csv=$this->get('/reports/export?kind=harvest')->assertOk()->streamedContent();$this->assertStringContainsString('My field',$csv);$this->assertStringNotContainsString('Hidden field',$csv);$this->assertStringContainsString("'=UNSAFE()",$csv);
 $this->get('/dashboard/reports?from=2027-01-01')->assertOk()->assertSee('No records match');$this->getJson('/reports/export?from=bad')->assertUnprocessable();
 }
 public function test_reports_require_login():void {$this->get('/dashboard/reports')->assertRedirect('/login');$this->get('/reports/export')->assertRedirect('/login');}
}
