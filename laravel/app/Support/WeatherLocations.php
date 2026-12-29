<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
class WeatherLocations {
 public static function snapshotRegisteredFarms(?int $farmId=null): int {
  $changed=0;
  DB::table('farms')->when($farmId,fn($q)=>$q->where('id',$farmId))->orderBy('id')->chunkById(100,function($farms)use(&$changed){foreach($farms as $farm){
   if($farm->latitude===null||$farm->longitude===null||abs($farm->latitude)>90||abs($farm->longitude)>180)continue;
   $changed+=DB::table('readings')->where('farm_id',$farm->id)
    ->where(fn($q)=>$q->whereNull('latitude')->orWhereNull('longitude'))
    ->where(fn($q)=>$q->whereNull('weather_latitude')->orWhereNull('weather_longitude'))
    ->update(['weather_latitude'=>$farm->latitude,'weather_longitude'=>$farm->longitude,'weather_location_source'=>'registered-farm-unverified-history']);
  }});
  return $changed;
 }
}
