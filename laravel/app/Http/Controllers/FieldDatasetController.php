<?php
namespace App\Http\Controllers;

use App\Support\FarmActivityDataset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FieldDatasetController extends Controller
{
 private function query(Request $request,bool $table=false) {
  $rules=['farm_id'=>'nullable|integer|min:1','kind'=>'nullable|in:harvest,nutrient','from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d|after_or_equal:from','q'=>'nullable|string|max:150','search.value'=>'nullable|string|max:150'];
  $rules['to']='nullable|date_format:Y-m-d'.($request->filled('from')?'|after_or_equal:from':'');$request->validate($rules);
  $base=FarmActivityDataset::base($request->user()->id);$total=(clone $base)->count();
  if($request->filled('farm_id')){DB::table('farms')->where('id',$request->integer('farm_id'))->where('user_id',$request->user()->id)->firstOrFail();$base->where('f.id',$request->integer('farm_id'));}
  if($request->filled('kind'))$base->where('l.kind',$request->input('kind'));
  if($request->filled('from'))$base->where('l.event_date','>=',$request->input('from'));
  if($request->filled('to'))$base->where('l.event_date','<=',$request->input('to'));
  $term=trim($table?$request->input('search.value',''):$request->input('q',''));
  if($term!=='')$base->where(function($q)use($term){foreach(['f.name','f.crop_code','f.upi','f.district','f.sector','f.cell','f.village','l.item'] as $field)$q->orWhere($field,'like','%'.$term.'%');if($range=\App\Support\RwandaSeason::dateRange($term))$q->orWhereBetween('l.event_date',$range);});
  return [$base,$total];
 }
 public function table(Request $request) {
  $request->validate(['draw'=>'nullable|integer|min:0','start'=>'nullable|integer|min:0|max:10000000','length'=>'nullable|integer|min:1|max:100','order.0.column'=>'nullable|integer|min:0|max:15','order.0.dir'=>'nullable|in:asc,desc']);
  [$query,$total]=$this->query($request,true);$filtered=(clone $query)->count();
  $summary=(clone $query)->selectRaw("SUM(CASE WHEN l.kind='harvest' THEN l.quantity_kg ELSE 0 END) as harvest_kg, SUM(CASE WHEN l.kind='nutrient' THEN l.quantity_kg ELSE 0 END) as fertilizer_kg")->first();
  $sort=['l.event_date','f.name','l.kind','l.item','l.quantity_kg','f.crop_code','f.upi','f.district','f.sector','f.cell','f.village','f.latitude','f.longitude','f.altitude','f.size_ha','l.event_date'];
  $rows=FarmActivityDataset::select($query)->orderBy($sort[$request->integer('order.0.column',0)],$request->input('order.0.dir','desc'))->orderByDesc('l.id')
   ->offset($request->integer('start',0))->limit($request->integer('length',25))->get()->map(fn($row)=>FarmActivityDataset::values($row));
  return response()->json(['draw'=>$request->integer('draw',0),'recordsTotal'=>$total,'recordsFiltered'=>$filtered,'data'=>$rows,
   'totals'=>['records'=>$filtered,'harvest_kg'=>(float)($summary->harvest_kg??0),'fertilizer_kg'=>(float)($summary->fertilizer_kg??0)]])->header('Cache-Control','private, no-store');
 }
 public function export(Request $request) {
  [$query]=$this->query($request);
  $headers=['event_date','farm_name','record_type','item','quantity_kg','crop_code','upi','district','sector','cell','village','latitude','longitude','altitude','registered_area_ha','season'];
  return response()->streamDownload(function()use($query,$headers){$out=fopen('php://output','w');fputcsv($out,$headers);
   foreach(FarmActivityDataset::select($query)->orderByDesc('l.event_date')->orderByDesc('l.id')->cursor() as $row){
    $values=array_map(fn($value)=>preg_match('/^[\s]*[=+@]/u',(string)$value)||preg_match('/^[\s]*-\D/u',(string)$value)?"'".$value:$value,FarmActivityDataset::values($row));fputcsv($out,$values);
   }fclose($out);
  },'soilscan-harvest-fertilizer.csv',['Content-Type'=>'text/csv','Cache-Control'=>'private, no-store']);
 }
}
