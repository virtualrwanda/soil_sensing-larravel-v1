<?php
namespace App\Http\Controllers;
use Illuminate\Support\Facades\{Auth,Cache,DB,Http};
class WeatherController extends Controller {
 public function show(int $farm){
 $field=DB::table('farms')->where('id',$farm)->where('user_id',Auth::id())->firstOrFail();
 try{$data=Cache::remember('farm-weather-v1-'.$farm.'-'.$field->latitude.'-'.$field->longitude,now()->addMinutes(15),function()use($field){
 $data=Http::connectTimeout(5)->timeout(15)->get('https://api.open-meteo.com/v1/forecast',['latitude'=>$field->latitude,'longitude'=>$field->longitude,'current'=>'temperature_2m,relative_humidity_2m,precipitation,wind_speed_10m','daily'=>'temperature_2m_max,temperature_2m_min,precipitation_sum','forecast_days'=>5,'timezone'=>'Africa/Kigali'])->throw()->json();
 if(!is_array($data)||!isset($data['current']['time'],$data['daily']['time'])||!is_array($data['daily']['time']))throw new \RuntimeException('Invalid weather response');
 return ['current'=>$data['current'],'daily'=>$data['daily'],'fetched_at'=>now()->toIso8601String(),'timezone'=>'Africa/Kigali'];});return response()->json($data);
 }catch(\Throwable $e){return response()->json(['message'=>'Weather is temporarily unavailable. Please try again shortly.'],503);}
 }
}
