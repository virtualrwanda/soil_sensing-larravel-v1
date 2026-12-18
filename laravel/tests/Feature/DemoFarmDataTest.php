<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Support\DemoFarmData;
class DemoFarmDataTest extends TestCase {
 use RefreshDatabase;
 public function test_demo_inserts_200_readings_and_is_repeatable():void {$u=User::factory()->create();$a=DemoFarmData::insert($u->id);$this->assertSame(200,$a['readings_inserted']);$this->assertDatabaseCount('farms',3);$this->assertDatabaseCount('devices',3);$this->assertDatabaseCount('readings',200);$this->assertDatabaseCount('farm_logs',36);$this->assertSame(200,DB::table('readings')->where('calculation_version','1.0')->count());$this->assertSame(0,DB::table('farms')->whereNotNull('upi')->count());$this->assertSame(0,DemoFarmData::insert($u->id)['readings_inserted']);$this->assertDatabaseCount('readings',200);$this->assertDatabaseCount('farm_logs',36);$this->actingAs($u)->getJson('/datasets/table')->assertOk()->assertJsonPath('recordsTotal',200);}
}
