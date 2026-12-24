<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
class DemoFarmData {
 public static function insert(int $userId):array {
 if(!DB::table('users')->where('id',$userId)->exists())throw new \InvalidArgumentException('User not found.');
 return DB::transaction(function()use($userId){$inserted=0;$farmIds=[];
 $specs=[['DEMO - Kigali maize','MAIZE',2.4,-1.9441,30.0619,1490,67],['DEMO - Musanze potatoes','POTATO',1.8,-1.4998,29.6349,1850,67],['DEMO - Huye beans','BEAN',3.2,-2.5967,29.7394,1700,66]];
 foreach($specs as $i=>[$name,$crop,$area,$lat,$lon,$alt,$count]){
 $serial='DEMO-U'.$userId.'-F'.($i+1);$device=DB::table('devices')->where('serial',$serial)->first();
 if($device){$farm=DB::table('farms')->where('id',$device->farm_id)->where('user_id',$userId)->first();if(!$farm)throw new \RuntimeException('Demo serial conflict.');$farmId=$farm->id;$deviceId=$device->id;}
 else{$farmId=DB::table('farms')->insertGetId(['user_id'=>$userId,'name'=>$name,'crop_code'=>$crop,'size_ha'=>$area,'latitude'=>$lat,'longitude'=>$lon,'altitude'=>$alt,'parcel_source'=>'Synthetic demo location; not a surveyed parcel','created_at'=>now(),'updated_at'=>now()]);$deviceId=DB::table('devices')->insertGetId(['farm_id'=>$farmId,'serial'=>$serial,'token_hash'=>hash('sha256',bin2hex(random_bytes(32))),'created_at'=>now(),'updated_at'=>now()]);}
 $farmIds[]=$farmId;
 // Fixed period per existing demo device keeps repeat runs idempotent.
 $base=DB::table('readings')->where('device_id',$deviceId)->min('recorded_at');$start=$base?\Carbon\CarbonImmutable::parse($base,'Africa/Kigali'):now()->subDays(29)->startOfDay()->toImmutable();
 for($j=0;$j<$count;$j++){$time=$start->addMinutes((int)round($j*29*24*60/($count-1)))->format('Y-m-d H:i:s');if(DB::table('readings')->where('device_id',$deviceId)->where('recorded_at',$time)->exists())continue;$wave=sin($j*.43+$i);$r=['n'=>round(35+$i*9+8*$wave,2),'p'=>round(18+$i*4+3*cos($j*.31),2),'k'=>round(140+$i*25+20*$wave,2),'ph'=>round(5.8+$i*.25+.18*cos($j*.2),2),'moisture'=>round(36+$i*5+9*$wave,2),'temperature'=>round(23-$i*2+3*sin($j*.5),2),'ec'=>round(420+$i*80+65*$wave,2),'farm_size_ha'=>$area,'latitude'=>$lat,'longitude'=>$lon,'altitude'=>$alt];DB::table('readings')->insert($r+['farm_id'=>$farmId,'device_id'=>$deviceId,'recorded_at'=>$time,'derived_parameters'=>json_encode(SoilChemistry::calculate((object)$r)),'calculation_version'=>'1.0','created_at'=>now(),'updated_at'=>now()]);$inserted++;}
 foreach(range(0,5) as $month){foreach(['harvest','nutrient'] as $kind){$item=$kind==='harvest'?'DEMO '.$crop:'DEMO NPK product';$date=$start->startOfMonth()->subMonths($month)->addDays(10)->toDateString();if(!DB::table('farm_logs')->where('farm_id',$farmId)->where('item',$item)->where('event_date',$date)->exists())DB::table('farm_logs')->insert(['farm_id'=>$farmId,'kind'=>$kind,'item'=>$item,'quantity_kg'=>$kind==='harvest'?400+$i*180+$month*25:25+$i*10+$month*2,'event_date'=>$date,'created_at'=>now(),'updated_at'=>now()]);}}
 }
 return ['farms'=>count($farmIds),'readings_inserted'=>$inserted,'readings_total'=>DB::table('readings')->whereIn('device_id',DB::table('devices')->whereIn('farm_id',$farmIds)->pluck('id'))->count()];});
 }
}
