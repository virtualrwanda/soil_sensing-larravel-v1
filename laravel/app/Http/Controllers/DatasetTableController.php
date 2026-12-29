<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB};
use App\Support\SoilChemistry;
class DatasetTableController extends Controller {
 public function index(Request $r){
 $r->validate(['draw'=>'nullable|integer|min:0','start'=>'nullable|integer|min:0|max:10000000','length'=>'nullable|integer|min:1|max:100','search.value'=>'nullable|string|max:150','order.0.column'=>'nullable|integer|min:0|max:23','order.0.dir'=>'nullable|in:asc,desc']);
 $q=DB::table('readings as r')->join('devices as d','d.id','=','r.device_id')->join('farms as f',function($join){$join->on('f.id','=',DB::raw('COALESCE(r.farm_id,d.farm_id)'));})->where('f.user_id',Auth::id());$total=(clone $q)->count();$term=trim($r->input('search.value',''));if($term!=='')$q->where(function($q)use($term){foreach(['f.name','f.crop_code','f.upi','d.serial','f.district','f.sector','f.cell','f.village','r.recorded_at'] as $col)$q->orWhere($col,'like','%'.$term.'%');});$filtered=(clone $q)->count();
 $sort=['r.recorded_at','f.name','d.serial','f.crop_code','f.upi','r.n','r.p','r.k','r.ph','r.moisture','r.temperature','r.ec','r.farm_size_ha','r.latitude','r.longitude','r.altitude',null,null,null,null,'f.district','f.sector','f.cell','f.village'];$index=(int)$r->input('order.0.column',0);$q->orderBy($sort[$index]??'r.recorded_at',$r->input('order.0.dir','desc'))->orderByDesc('r.id');
 $rows=$q->selectRaw('COALESCE(r.farm_id,d.farm_id) as selected_farm_id')->addSelect('r.*','d.serial','f.name as farm_name','f.crop_code','f.upi','f.district','f.sector','f.cell','f.village')->offset((int)$r->input('start',0))->limit((int)$r->input('length',25))->get()->map(function($row){$calc=SoilChemistry::calculate($row);$a=[];foreach(['recorded_at','farm_name','serial','crop_code','upi','n','p','k','ph','moisture','temperature','ec','farm_size_ha','latitude','longitude','altitude'] as $key)$a[]=$row->$key;foreach(['hydrogen_activity','ec_ds_m','p2o5_equivalent','k2o_equivalent'] as $key)$a[]=$calc[$key];foreach(['district','sector','cell','village'] as $key)$a[]=$row->$key;$weather=\App\Support\ReadingWeather::find($row,(object)['id'=>$row->farm_id??$row->selected_farm_id]);return array_merge($a,\App\Support\ReadingWeather::values($weather),\App\Support\ReadingWeather::location($row));});return response()->json(['draw'=>(int)$r->input('draw',0),'recordsTotal'=>$total,'recordsFiltered'=>$filtered,'data'=>$rows]);
 }
}
