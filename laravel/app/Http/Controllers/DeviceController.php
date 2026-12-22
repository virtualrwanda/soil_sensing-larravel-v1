<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB};
class DeviceController extends Controller {
 public static function authenticate(Request $r){$serial=$r->input('serial');abort_unless(is_string($serial)&&strlen($serial)<=120,422,'A device serial is required.');$d=DB::table('devices')->where('serial',$serial)->first();abort_unless($d&&$d->enabled&&$r->bearerToken()&&hash_equals($d->token_hash,hash('sha256',$r->bearerToken())),401,'Invalid or disabled device credentials');return $d;}
 public function configuration(Request $r){$d=self::authenticate($r);$f=DB::table('farms')->where('id',$d->farm_id)->first();return response()->json(['serial'=>$d->serial,'farm'=>['name'=>$f->name,'crop_code'=>$f->crop_code,'size_ha'=>$f->size_ha,'latitude'=>$f->latitude,'longitude'=>$f->longitude,'altitude'=>$f->altitude],'report_interval_seconds'=>$d->report_interval_seconds,'timezone'=>'Africa/Kigali','endpoints'=>['readings'=>url('/api/readings'),'configuration'=>url('/api/device/config'),'heartbeat'=>url('/api/device/heartbeat')],'units'=>['n'=>'mg/kg','p'=>'mg/kg','k'=>'mg/kg','ph'=>'pH','moisture'=>'percent','temperature'=>'Celsius','ec'=>'uS/cm']]);}
 public function heartbeat(Request $r){$d=self::authenticate($r);DB::table('devices')->where('id',$d->id)->update(['last_seen_at'=>now(),'updated_at'=>now()]);return response()->json(['ok'=>true,'serial'=>$d->serial,'server_time'=>now()->toIso8601String()]);}
 private function owned(int $id){return DB::table('devices')->join('farms','farms.id','=','devices.farm_id')->where('devices.id',$id)->where('farms.user_id',Auth::id())->select('devices.*')->firstOrFail();}
 public function update(Request $r,int $device){$this->owned($device);$v=$r->validate(['report_interval_seconds'=>'required|integer|between:30,86400','enabled'=>'required|boolean']);DB::table('devices')->where('id',$device)->update($v+['updated_at'=>now()]);return back()->with('status','Device configuration saved. The device must fetch configuration to apply the interval.');}
 public function rotate(int $device){$this->owned($device);$key=bin2hex(random_bytes(32));DB::table('devices')->where('id',$device)->update(['token_hash'=>hash('sha256',$key),'updated_at'=>now()]);return back()->with('status','Replace the key on this device now. New key (shown once): '.$key);}
}
