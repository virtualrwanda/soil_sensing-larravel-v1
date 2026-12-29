<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
class DatasetSeasonTest extends TestCase {
 use RefreshDatabase;
 public function test_sensor_and_farm_event_datasets_export_season_for_the_record_date(): void {
  $owner=User::factory()->create();$farm=DB::table('farms')->insertGetId(['user_id'=>$owner->id,'name'=>'Season field','crop_code'=>'BEAN','size_ha'=>1,'latitude'=>-1.94,'longitude'=>30.06]);
  $device=DB::table('devices')->insertGetId(['farm_id'=>$farm,'serial'=>'SEASON-DEVICE','token_hash'=>str_repeat('a',64)]);
  $cases=['2026-02-28'=>'A 2026','2026-03-01'=>'B 2026','2026-06-30'=>'B 2026','2026-07-01'=>'C 2026','2026-08-31'=>'C 2026','2026-09-01'=>'A 2027','2027-02-28'=>'A 2027','2027-03-01'=>'B 2027'];
  $i=0;foreach($cases as $date=>$season){DB::table('readings')->insert(['farm_id'=>$farm,'device_id'=>$device,'recorded_at'=>$date.' 10:00:00']);DB::table('farm_logs')->insert(['farm_id'=>$farm,'kind'=>$i++%2?'nutrient':'harvest','item'=>'Season record','quantity_kg'=>10,'event_date'=>$date]);}
  $this->actingAs($owner);
  $sensor=$this->getJson('/datasets/table?length=100&order[0][column]=35&order[0][dir]=asc')->assertOk()->assertJsonCount(8,'data')->json('data');
  foreach($sensor as $row)$this->assertSame($cases[substr($row[0],0,10)],$row[35]);
  $events=$this->getJson('/datasets/field-records/table?length=100&order[0][column]=15&order[0][dir]=asc')->assertOk()->assertJsonCount(8,'data')->json('data');
  foreach($events as $row)$this->assertSame($cases[$row[0]],$row[15]);
  foreach(['/datasets/export'=>'time','/datasets/field-records/export'=>'event_date'] as $url=>$dateColumn){
   $csv=$this->get($url)->assertOk()->streamedContent();$lines=preg_split('/\r?\n/',trim($csv));$headers=str_getcsv(array_shift($lines));$this->assertContains('season',$headers);$this->assertCount(8,$lines);
   foreach($lines as $line){$row=array_combine($headers,str_getcsv($line));$this->assertSame($cases[substr($row[$dateColumn],0,10)],$row['season']);}
  }
  $this->getJson('/datasets/table?search[value]=A%202027')->assertOk()->assertJsonPath('recordsFiltered',2);
  $this->getJson('/datasets/field-records/table?search[value]=C%202026')->assertOk()->assertJsonPath('recordsFiltered',2);
  $csv=$this->get('/datasets/field-records/export?q=A%202027')->assertOk()->streamedContent();$this->assertStringNotContainsString('2026-08-31',$csv);$this->assertStringContainsString('2026-09-01',$csv);$this->assertStringContainsString('2027-02-28',$csv);
  $this->get('/dashboard/datasets')->assertOk()->assertSee('Season')->assertSee('Season A uses its ending year.');
 }
}
