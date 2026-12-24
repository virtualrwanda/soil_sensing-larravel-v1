<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
class OverviewData {
 public static function forUser(int $id,?int $farmId=null):array {
 $base=DB::table('farm_logs as l')->join('farms as f','f.id','=','l.farm_id')->where('f.user_id',$id)->when($farmId,fn($q)=>$q->where('f.id',$farmId));
 $activity=(clone $base)->select('l.*','f.name as farm_name')->orderByDesc('l.event_date')->orderByDesc('l.id')->limit(5)->get();
 $period=(clone $base)->whereBetween('l.event_date',[now()->startOfMonth()->toDateString(),now()->toDateString()]);
 $month=['harvest'=>(float)(clone $period)->where('l.kind','harvest')->sum('l.quantity_kg'),'fertilizer'=>(float)(clone $period)->where('l.kind','nutrient')->sum('l.quantity_kg'),'records'=>(clone $period)->count()];
 $readings=DB::table('readings as r')->join('devices as d','d.id','=','r.device_id')->join('farms as f',function($join){$join->on('f.id','=',DB::raw('COALESCE(r.farm_id,d.farm_id)'));})->where('f.user_id',$id)->when($farmId,fn($q)=>$q->where('f.id',$farmId));$latest=(clone $readings)->max('r.recorded_at');$count=(clone $readings)->count();$trend=(clone $readings)->whereBetween('r.recorded_at',[now()->subDays(29)->startOfDay(),now()])->selectRaw('DATE(r.recorded_at) as day, AVG(r.n) as n, AVG(r.p) as p, AVG(r.k) as k, AVG(r.ph) as ph, AVG(r.moisture) as moisture, AVG(r.temperature) as temperature, AVG(r.ec) as ec')->groupByRaw('DATE(r.recorded_at)')->orderBy('day')->get()->keyBy('day');
 $lineData=[];for($i=29;$i>=0;$i--){$day=now()->subDays($i)->toDateString();$row=['day'=>$day];foreach(['n','p','k','ph','moisture','temperature','ec'] as $key){$value=$trend->get($day)?->$key;$row[$key]=$value===null?null:round((float)$value,3);}$lineData[]=$row;}
 return compact('activity','month','latest','count','lineData');
 }
}
