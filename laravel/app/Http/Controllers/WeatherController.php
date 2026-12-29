<?php
namespace App\Http\Controllers;
use Illuminate\Support\Facades\{Auth,DB};
class WeatherController extends Controller {
 public function show(int $farm){
  $field=DB::table('farms')->where('id',$farm)->where('user_id',Auth::id())->firstOrFail();
  try{return response()->json(\App\Support\FarmWeather::collect($field));}
  catch(\Throwable $e){report($e);return response()->json(['message'=>'Weather is temporarily unavailable. Please try again shortly.'],503);}
 }
 public function export(){
  $rows=DB::table('weather_readings as w')->join('farms as f','f.id','=','w.farm_id')->where('f.user_id',Auth::id())->select('w.*','f.name as farm_name')->orderBy('w.id');
  return response()->streamDownload(function()use($rows){$out=fopen('php://output','w');$keys=['farm_id','farm_name','latitude','longitude','source','recorded_at','fetched_at','temperature_2m','relative_humidity_2m','precipitation','wind_speed_10m'];fputcsv($out,$keys);foreach($rows->cursor() as $row)fputcsv($out,array_map(fn($key)=>$row->$key,$keys));fclose($out);},'farm-weather.csv',['Content-Type'=>'text/csv','Cache-Control'=>'private, no-store']);
 }
}
