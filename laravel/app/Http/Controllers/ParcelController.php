<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB};
use Illuminate\Validation\ValidationException;
class ParcelController extends Controller {
 public function update(Request $r,int $farm){
 $f=DB::table('farms')->where('id',$farm)->where('user_id',Auth::id())->firstOrFail();
 $v=$r->validate(['upi'=>['required','regex:~^[1-5]/[0-9]{2}/[0-9]{2}/[0-9]{2}/[0-9]+$~','max:80'],'district'=>'nullable|string|max:100','sector'=>'nullable|string|max:100','cell'=>'nullable|string|max:100','village'=>'nullable|string|max:100','parcel_area_m2'=>'nullable|numeric|gt:0|max:10000000000','parcel_source'=>'required|string|max:255','boundary'=>'nullable|string|max:200000']);
 if(!empty($v['boundary'])){try{$geo=json_decode($v['boundary'],true,512,JSON_THROW_ON_ERROR);}catch(\Throwable $e){throw ValidationException::withMessages(['boundary'=>'Enter valid GeoJSON geometry.']);}
 if(($geo['type']??null)==='Feature')$geo=$geo['geometry']??[];
 if(!in_array($geo['type']??'', ['Polygon','MultiPolygon'],true)||empty($geo['coordinates']))throw ValidationException::withMessages(['boundary'=>'A GeoJSON Polygon or MultiPolygon is required.']);
 $polys=$geo['type']==='Polygon'?[$geo['coordinates']]:$geo['coordinates'];
 foreach($polys as $poly){if(!is_array($poly)||!count($poly))throw ValidationException::withMessages(['boundary'=>'Invalid polygon.']);foreach($poly as $ring){if(!is_array($ring)||count($ring)<4||$ring[0]!==$ring[count($ring)-1])throw ValidationException::withMessages(['boundary'=>'Polygon rings must be closed with at least four positions.']);foreach($ring as $pos){if(!is_array($pos)||count($pos)<2||!is_numeric($pos[0])||!is_numeric($pos[1])||$pos[0]<28||$pos[0]>31||$pos[1]<-3||$pos[1]>-1)throw ValidationException::withMessages(['boundary'=>'Use Rwanda longitude/latitude coordinates (WGS84).']);}}}
 $v['parcel_boundary']=json_encode($geo);
 }
 unset($v['boundary']);$v['updated_at']=now();DB::table('farms')->where('id',$f->id)->update($v);return back()->with('status','Parcel information saved as user-provided. Registry verification is not connected.');
 }
}
