<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Artisan::command('soil:calculate-existing',function(){
 $count=0;\Illuminate\Support\Facades\DB::table('readings')->whereNull('calculation_version')->orderBy('id')->chunkById(500,function($rows)use(&$count){foreach($rows as $row){\Illuminate\Support\Facades\DB::table('readings')->where('id',$row->id)->whereNull('calculation_version')->update(['derived_parameters'=>json_encode(\App\Support\SoilChemistry::calculate($row)),'calculation_version'=>'1.0']);$count++;}});$this->info("Calculated parameters for $count existing readings.");
})->purpose('Apply versioned soil conversions to existing sensor readings without changing raw data');

\Illuminate\Support\Facades\Artisan::command('soil:demo {user : Account ID that owns the demo farms}',function(){ $result=\App\Support\DemoFarmData::insert((int)$this->argument('user'));$this->info(json_encode($result));})->purpose('Insert 200 synthetic readings across three labelled demo farms');
