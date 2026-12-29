<?php
namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class FieldDatasetTest extends TestCase
{
 use RefreshDatabase;
 private function farm(User $owner,string $name='Field without sensors'): int {return DB::table('farms')->insertGetId(['user_id'=>$owner->id,'name'=>$name,'crop_code'=>'BEAN','size_ha'=>2,'latitude'=>-1.94,'longitude'=>30.06,'altitude'=>1500,'district'=>'Gasabo']);}
 private function log(int $farm,string $kind,string $item,float $quantity,string $date='2026-12-18'): void {DB::table('farm_logs')->insert(['farm_id'=>$farm,'kind'=>$kind,'item'=>$item,'quantity_kg'=>$quantity,'event_date'=>$date]);}
 public function test_field_dataset_includes_farms_without_devices_and_scopes_filters_totals_and_csv(): void {
  $u=User::factory()->create();$farm=$this->farm($u);$other=$this->farm(User::factory()->create(),'Private neighbour');
  $this->log($farm,'harvest','Beans',100);$this->log($farm,'nutrient','Urea',12.5);$this->log($farm,'harvest','Beans later',40,'2026-12-19');$this->log($other,'harvest','Private crop',999);
  $this->actingAs($u)->getJson('/datasets/field-records/table?draw=2&length=1')->assertOk()->assertJsonPath('draw',2)->assertJsonPath('recordsTotal',3)->assertJsonPath('recordsFiltered',3)->assertJsonCount(1,'data')->assertJsonPath('totals.harvest_kg',140)->assertJsonPath('totals.fertilizer_kg',12.5);
  $this->getJson('/datasets/field-records/table?kind=nutrient&from=2026-12-18&to=2026-12-18')->assertOk()->assertJsonPath('recordsFiltered',1)->assertJsonPath('data.0.2','Fertilizer')->assertJsonPath('data.0.3','Urea')->assertJsonPath('data.0.4',12.5)->assertJsonPath('data.0.11',-1.94)->assertJsonPath('data.0.13',1500)->assertJsonPath('totals.harvest_kg',0);
  $this->getJson('/datasets/field-records/table?search[value]=Urea')->assertJsonPath('recordsFiltered',1);
  $this->getJson('/datasets/field-records/table?to=2026-12-18')->assertOk()->assertJsonPath('recordsFiltered',2);
  $csv=$this->get('/datasets/field-records/export?kind=nutrient')->assertOk()->streamedContent();$this->assertStringContainsString('Fertilizer,Urea,12.5',$csv);$this->assertStringNotContainsString('Private crop',$csv);$this->assertStringNotContainsString('Beans later',$csv);
  $this->get('/dashboard/datasets')->assertOk()->assertSee('Harvest &amp; fertilizer dataset',false)->assertSee('Add a harvest or fertilizer record')->assertDontSee('Private neighbour');$this->assertDatabaseCount('readings',0);
 }
 public function test_daily_totals_join_by_original_farm_and_reading_date_without_multiplying_sensor_rows(): void {
  $u=User::factory()->create();$farm=$this->farm($u,'Original');$destination=$this->farm($u,'Destination');
  $device=DB::table('devices')->insertGetId(['farm_id'=>$destination,'serial'=>'EVENT-SENSOR','token_hash'=>str_repeat('b',64)]);
  foreach(['2026-12-18 10:00:00','2026-12-18 11:00:00','2026-12-19 10:00:00'] as $time)DB::table('readings')->insert(['farm_id'=>$farm,'device_id'=>$device,'recorded_at'=>$time]);
  $this->log($farm,'harvest','Beans',100);$this->log($farm,'harvest','Beans extra',50);$this->log($farm,'nutrient','Urea',12.5);$this->log($destination,'harvest','Other farm',999);
  $this->actingAs($u)->getJson('/datasets/table?order[0][column]=0&order[0][dir]=asc')->assertOk()->assertJsonPath('recordsTotal',3)->assertJsonCount(3,'data')->assertJsonPath('data.0.33',150)->assertJsonPath('data.0.34',12.5)->assertJsonPath('data.1.33',150)->assertJsonPath('data.2.33',null)->assertJsonPath('data.2.34',null);
  $csv=$this->get('/datasets/export')->assertOk()->streamedContent();$lines=preg_split('/\r?\n/',trim($csv));$headers=str_getcsv(array_shift($lines));$first=array_combine($headers,str_getcsv($lines[0]));$last=array_combine($headers,str_getcsv($lines[2]));
  $this->assertCount(3,$lines);$this->assertEquals(150,$first['farm_harvest_kg_on_reading_date']);$this->assertEquals(12.5,$first['farm_fertilizer_kg_on_reading_date']);$this->assertSame('',$last['farm_harvest_kg_on_reading_date']);
  $this->getJson('/datasets/table?order[0][column]=33&order[0][dir]=desc')->assertOk();
 }
 public function test_field_record_validation_ownership_and_csv_formula_escaping(): void {
  $owner=User::factory()->create();$farm=$this->farm($owner,'=1+1');$this->log($farm,'nutrient','@dangerous product',2);
  $this->getJson('/datasets/field-records/table')->assertUnauthorized();$this->get('/datasets/field-records/export')->assertRedirect('/login');
  $this->actingAs(User::factory()->create())->getJson('/datasets/field-records/table?farm_id='.$farm)->assertNotFound();
  $this->get('/datasets/field-records/export?farm_id='.$farm)->assertNotFound();
  $this->actingAs($owner)->getJson('/datasets/field-records/table?from=2026-12-19&to=2026-12-18')->assertUnprocessable();
  $this->getJson('/datasets/field-records/table?kind=other')->assertUnprocessable();$this->getJson('/datasets/field-records/table?length=999')->assertUnprocessable();
  $csv=$this->get('/datasets/field-records/export')->assertOk()->streamedContent();$this->assertStringContainsString("'=1+1",$csv);$this->assertStringContainsString("'@dangerous product",$csv);
 }
}
