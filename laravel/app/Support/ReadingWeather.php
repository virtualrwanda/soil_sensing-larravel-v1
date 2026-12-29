<?php
namespace App\Support;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
class ReadingWeather {
 const KEYS=['temperature_2m','relative_humidity_2m','precipitation','wind_speed_10m','recorded_at','source'];
 public static function find(?object $reading,object $farm): ?object {
  if(!$reading||!\Illuminate\Support\Facades\Schema::hasTable('weather_readings'))return null;
  // Require a complete location pair; never combine one device coordinate with a farm coordinate.
  $lat=$reading->latitude??null;$lon=$reading->longitude??null;
  if($lat===null||$lon===null)return null;
  $time=CarbonImmutable::parse($reading->recorded_at,'Africa/Kigali')->utc();
  return DB::table('weather_readings')->where('farm_id',$farm->id)
   ->whereBetween('latitude',[(float)$lat-0.00001,(float)$lat+0.00001])
   ->whereBetween('longitude',[(float)$lon-0.00001,(float)$lon+0.00001])
   ->whereBetween('recorded_at',[$time->startOfHour()->format('Y-m-d H:i:s'),$time->format('Y-m-d H:i:s')])
   ->orderByDesc('recorded_at')->first();
 }
 public static function values(?object $weather): array {return array_map(fn($key)=>$weather->$key??null,self::KEYS);}
}
