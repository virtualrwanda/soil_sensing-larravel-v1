<?php
namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class FarmActivityDataset
{
 public static function attachDaily(Builder $query): Builder {
  $daily=DB::table('farm_logs')->whereIn('kind',['harvest','nutrient'])->select('farm_id','event_date')
   ->selectRaw("SUM(CASE WHEN kind='harvest' THEN quantity_kg ELSE NULL END) as harvest_kg, SUM(CASE WHEN kind='nutrient' THEN quantity_kg ELSE NULL END) as fertilizer_kg")
   ->groupBy('farm_id','event_date');
  return $query->leftJoinSub($daily,'daily_activity',function($join){$join->on('daily_activity.farm_id','=','f.id')->on('daily_activity.event_date','=',DB::raw('DATE(r.recorded_at)'));});
 }
 public static function base(int $user): Builder {
  return DB::table('farm_logs as l')->join('farms as f','f.id','=','l.farm_id')->where('f.user_id',$user)->whereIn('l.kind',['harvest','nutrient']);
 }
 public static function select(Builder $query): Builder {
  return $query->select('l.id','l.event_date','l.kind','l.item','l.quantity_kg','f.name as farm_name','f.crop_code','f.upi','f.district','f.sector','f.cell','f.village','f.latitude','f.longitude','f.altitude','f.size_ha');
 }
 public static function values(object $row): array {
  return [$row->event_date,$row->farm_name,$row->kind==='harvest'?'Harvest':'Fertilizer',$row->item,(float)$row->quantity_kg,$row->crop_code,$row->upi,$row->district,$row->sector,$row->cell,$row->village,$row->latitude,$row->longitude,$row->altitude,$row->size_ha,RwandaSeason::forDate($row->event_date)];
 }
}
