<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class LiveReadingController extends Controller {
 public function index(Request $request){
 $request->validate(['farm_id'=>'nullable|integer|min:1']);$farmId=$request->filled('farm_id')?(int)$request->farm_id:null;
 $farms=DB::table('farms')->where('user_id',$request->user()->id)->when($farmId,fn($q)=>$q->where('id',$farmId))->select('id','name')->get();if($farmId)abort_if($farms->isEmpty(),404);
 $rows=DB::table('devices as d')->whereIn('d.farm_id',$farms->pluck('id'))->leftJoin('readings as r',function($join){$join->on('r.device_id','=','d.id')->whereRaw('r.id = (SELECT r2.id FROM readings r2 WHERE r2.device_id = d.id AND r2.id > d.reading_floor_id AND (r2.farm_id = d.farm_id OR r2.farm_id IS NULL) ORDER BY r2.recorded_at DESC, r2.id DESC LIMIT 1)');})->select('r.*','d.id as selected_device_id','d.farm_id as selected_farm_id','d.serial')->selectRaw('0 as is_archived')->unionAll(\App\Support\FarmReadingHistory::query($farms->pluck('id')->all()))->get()->groupBy('selected_farm_id');
 foreach($farms as $farm)$farm->devices=($rows[$farm->id]??collect())->map(fn($row)=>\App\Support\FarmReadingHistory::device($row));
 return response()->view('partials.overview-live-readings',compact('farms'))->header('Cache-Control','private, no-store');
 }
}
