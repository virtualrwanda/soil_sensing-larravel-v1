<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
class FarmAnalytics {
 public static function forUser(int $userId,?int $farmId=null):array {
 $farms=DB::table('farms')->where('user_id',$userId)->when($farmId,fn($q)=>$q->where('id',$farmId))->get();$ids=$farms->pluck('id');$devices=DB::table('devices')->whereIn('farm_id',$ids)->get();$logs=DB::table('farm_logs')->whereIn('farm_id',$ids)->get();
 $latest=collect();foreach($devices as $device){$r=DB::table('readings')->where('device_id',$device->id)->where('id','>',$device->reading_floor_id)->where(function($q)use($device){$q->where('farm_id',$device->farm_id)->orWhereNull('farm_id');})->orderByDesc('recorded_at')->orderByDesc('id')->first();if($r)$latest->push($r);}
 $trend=DB::table('readings')->where(function($q)use($ids,$devices){$q->whereIn('farm_id',$ids)->orWhere(function($legacy)use($devices){$legacy->whereNull('farm_id')->whereIn('device_id',$devices->pluck('id'));});})->where('recorded_at','>=',now()->subDays(29)->startOfDay())->where('recorded_at','<=',now())->selectRaw('DATE(recorded_at) as day, AVG(moisture) as moisture, AVG(temperature) as temperature')->groupByRaw('DATE(recorded_at)')->orderBy('day')->get();
 $monthly=collect();for($i=5;$i>=0;$i--){$start=now()->startOfMonth()->subMonths($i);$end=$start->copy()->addMonth();$slice=$logs->filter(fn($l)=>$l->event_date >= $start->toDateString() && $l->event_date < $end->toDateString());$monthly->push(['month'=>$start->format('M Y'),'harvest'=>(float)$slice->where('kind','harvest')->sum('quantity_kg'),'nutrient'=>(float)$slice->where('kind','nutrient')->sum('quantity_kg')]);}
 $crops=$farms->groupBy(fn($f)=>strtoupper(trim($f->crop_code)))->map(fn($g,$name)=>['name'=>$name,'area'=>(float)$g->sum('size_ha'),'count'=>$g->count()])->values();
 $fertilizers=$logs->where('kind','nutrient')->groupBy(fn($l)=>strtoupper(trim($l->item)))->map(fn($g,$name)=>['name'=>$name,'kg'=>(float)$g->sum('quantity_kg'),'applications'=>$g->count()])->sortByDesc('kg')->values();
 $stale=$devices->count()-$latest->filter(fn($r)=>$r->recorded_at>=now()->subDay()->format('Y-m-d H:i:s')&&$r->recorded_at<=now()->format('Y-m-d H:i:s'))->count();
 $insights=[];if(!$farms->count())$insights[]=['title'=>'Start with your first field','body'=>'Register a farm and crop to begin building your farm overview.'];if($stale)$insights[]=['title'=>'Check device connectivity','body'=>"$stale device(s) have no reading within the last 24 hours. Check power and connectivity before interpreting trends."];
 if($crops->count()){$top=$crops->sortByDesc('area')->first();$insights[]=['title'=>'Your largest crop allocation','body'=>$top['name'].' occupies '.round($top['area'],2).' ha across '.$top['count'].' farm(s).'];}
 if($fertilizers->count()){$top=$fertilizers->first();$insights[]=['title'=>'Most recorded fertilizer product','body'=>$top['name'].' totals '.round($top['kg'],2).' kg across '.$top['applications'].' application(s). Product weight does not equal elemental nutrient content.'];}
 if($latest->count())$insights[]=['title'=>'Sensor coverage','body'=>$latest->count().' of '.$devices->count().' devices have readings. Summary averages use the latest available reading per device, including older readings.'];
 return compact('trend','monthly','crops','fertilizers','insights')+['stats'=>['farms'=>$farms->count(),'area'=>(float)$farms->sum('size_ha'),'crops'=>$crops->count(),'devices'=>$devices->count(),'harvest'=>(float)$logs->where('kind','harvest')->sum('quantity_kg'),'fertilizer'=>(float)$logs->where('kind','nutrient')->sum('quantity_kg'),'moisture'=>$latest->avg('moisture'),'temperature'=>$latest->avg('temperature'),'stale'=>$stale]];
 }
}
