<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use App\Models\User;
class DatasetTest extends TestCase {
 use RefreshDatabase;
 private function csv($second=''){return UploadedFile::fake()->createWithContent('readings.csv',"serial,time,n,p,k,ph,moisture,temperature,ec,farm_size_ha,latitude,longitude,altitude\nRW1,2026-12-18T10:00:00+02:00,45,22,160,6.3,38,24,450,1.5,-1.94,30.06,1500\n".$second);}
 public function test_import_calculates_and_exports_full_data():void {$u=User::factory()->create();$id=DB::table('farms')->insertGetId(['user_id'=>$u->id,'name'=>'My farm','crop_code'=>'BEAN','size_ha'=>1.5,'latitude'=>-1.94,'longitude'=>30.06]);DB::table('devices')->insert(['farm_id'=>$id,'serial'=>'RW1','token_hash'=>hash('sha256','key')]);$this->actingAs($u)->post('/datasets/import',['dataset'=>$this->csv()])->assertRedirect()->assertSessionHasNoErrors();$this->assertDatabaseHas('readings',['n'=>45,'calculation_version'=>'1.0']);$this->post('/datasets/import',['dataset'=>$this->csv()])->assertSessionHasErrors('dataset');$this->assertDatabaseCount('readings',1);$this->get('/dashboard/datasets')->assertOk()->assertSee('Upload a complete sensor dataset');$export=$this->get('/datasets/export')->assertOk()->streamedContent();$this->assertStringContainsString('My farm',$export);$this->assertStringContainsString('hydrogen_activity',$export);}
 public function test_foreign_devices_are_rejected_without_partial_insert():void {$this->actingAs(User::factory()->create())->post('/datasets/import',['dataset'=>$this->csv()])->assertSessionHasErrors('dataset');$this->assertDatabaseCount('readings',0);}
}
