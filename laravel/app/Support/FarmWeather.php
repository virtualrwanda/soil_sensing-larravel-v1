<?php
namespace App\Support;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{Cache,DB,Http};
class FarmWeather {
 public static function collect(object $field): array {
  return Cache::remember('farm-weather-v2-'.$field->id.'-'.$field->latitude.'-'.$field->longitude,now()->addMinutes(15),function()use($field){
   $data=Http::connectTimeout(5)->timeout(15)->get('https://api.open-meteo.com/v1/forecast',[
    'latitude'=>$field->latitude,'longitude'=>$field->longitude,
    'current'=>'temperature_2m,relative_humidity_2m,precipitation,wind_speed_10m',
    'daily'=>'temperature_2m_max,temperature_2m_min,precipitation_sum','forecast_days'=>5,'timezone'=>'Africa/Kigali'
   ])->throw()->json();
   if(!is_array($data)||!isset($data['current']['time'],$data['daily']['time'])||!is_array($data['daily']['time']))throw new \RuntimeException('Invalid weather response');
   $recorded=CarbonImmutable::createFromFormat('!Y-m-d\TH:i',$data['current']['time'],'Africa/Kigali');
   if(!$recorded || $recorded->format('Y-m-d\TH:i')!==$data['current']['time'])throw new \RuntimeException('Invalid weather timestamp');
   $row=['farm_id'=>$field->id,'latitude'=>$field->latitude,'longitude'=>$field->longitude,'source'=>'open-meteo','recorded_at'=>$recorded->utc()->format('Y-m-d H:i:s'),'fetched_at'=>now()->utc()->format('Y-m-d H:i:s'),'payload'=>json_encode($data,JSON_THROW_ON_ERROR)];
   foreach(['temperature_2m','relative_humidity_2m','precipitation','wind_speed_10m'] as $key){$value=$data['current'][$key]??null;if($value!==null&&(!is_numeric($value)||!is_finite((float)$value)))throw new \RuntimeException('Invalid weather measurement');$row[$key]=$value;}
   DB::table('weather_readings')->upsert([$row],['farm_id','latitude','longitude','recorded_at'],['source','fetched_at','payload','temperature_2m','relative_humidity_2m','precipitation','wind_speed_10m']);
   return ['current'=>$data['current'],'daily'=>$data['daily'],'fetched_at'=>now()->toIso8601String(),'timezone'=>'Africa/Kigali'];
  });
 }
}
