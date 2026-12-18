<?php
namespace Tests\Unit;
use PHPUnit\Framework\TestCase;
use App\Support\SoilChemistry;
class SoilChemistryTest extends TestCase {
 public function test_conversions_and_opt_in_solution_estimate():void {$r=(object)['ph'=>6,'ec'=>1000,'p'=>10,'k'=>10];$v=SoilChemistry::calculate($r);$this->assertEqualsWithDelta(0.000001,$v['hydrogen_activity'],1e-12);$this->assertSame(1.0,$v['ec_ds_m']);$this->assertEqualsWithDelta(22.914,$v['p2o5_equivalent'],0.001);$this->assertEqualsWithDelta(12.046,$v['k2o_equivalent'],0.001);$this->assertNull($v['tds_estimate']);$this->assertSame(640.0,SoilChemistry::calculate($r,true)['tds_estimate']);}
 public function test_missing_and_invalid_inputs_do_not_create_results():void {foreach(SoilChemistry::calculate((object)[]) as $value)$this->assertNull($value);$v=SoilChemistry::calculate((object)['ph'=>15,'ec'=>-1,'p'=>'bad','k'=>-1],true);foreach($v as $value)$this->assertNull($value);$this->assertSame(0.0,SoilChemistry::calculate((object)['ec'=>0],true)['tds_estimate']);}
}
