<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonImmutable;
class ReadingController extends Controller {
 public function store(Request $r){$rules=['serial'=>'required|string|max:120','time'=>'sometimes|date'];foreach(['n'=>[0,100000],'p'=>[0,100000],'k'=>[0,100000],'ph'=>[0,14],'moisture'=>[0,100],'temperature'=>[-80,100],'ec'=>[0,100000],'latitude'=>[-90,90],'longitude'=>[-180,180],'altitude'=>[-500,10000],'farm_size_ha'=>[0,1000000]] as $k=>$range)$rules[$k]='nullable|numeric|between:'.implode(',',$range);$v=$r->validate($rules);$d=DeviceController::authenticate($r);if(!$d->upload_enabled){DB::table('devices')->where('id',$d->id)->update(['last_seen_at'=>now()]);return response()->json(['message'=>'Cloud data transfer is paused by the owner.','upload_paused'=>true],409);}$time=CarbonImmutable::parse($v['time']??'now')->setTimezone('Africa/Kigali');unset($v['serial'],$v['time']);$derived=\App\Support\SoilChemistry::calculate((object)$v);$id=DB::table('readings')->insertGetId($v+['derived_parameters'=>json_encode($derived),'calculation_version'=>'1.0']+['device_id'=>$d->id,'recorded_at'=>$time->format('Y-m-d H:i:s'),'created_at'=>now(),'updated_at'=>now()]);DB::table('devices')->where('id',$d->id)->update(['last_seen_at'=>now()]);return response()->json(['id'=>$id,'derived_parameters'=>$derived,'calculation_version'=>'1.0','season'=>\App\Support\RwandaSeason::forDate($time)],201);}
}
