<?php
namespace App\Support;
use Illuminate\Support\Facades\{DB,Auth};
class FarmReport {
 public static function query(){
 $v=request()->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d|after_or_equal:from','farm_id'=>'nullable|integer','kind'=>'nullable|in:harvest,nutrient']);
 $q=DB::table('farm_logs as l')->join('farms as f','f.id','=','l.farm_id')->where('f.user_id',Auth::id());
 if(!empty($v['from']))$q->where('l.event_date','>=',$v['from']);if(!empty($v['to']))$q->where('l.event_date','<=',$v['to']);if(!empty($v['farm_id']))$q->where('f.id',$v['farm_id']);if(!empty($v['kind']))$q->where('l.kind',$v['kind']);return $q;
 }
 public static function data():array {$q=self::query();return ['harvest'=>(float)(clone $q)->where('l.kind','harvest')->sum('l.quantity_kg'),'fertilizer'=>(float)(clone $q)->where('l.kind','nutrient')->sum('l.quantity_kg'),'count'=>(clone $q)->count(),'rows'=>$q->select('l.*','f.name as farm_name','f.upi')->orderByDesc('l.event_date')->orderByDesc('l.id')->paginate(20)->withQueryString()];}
}
