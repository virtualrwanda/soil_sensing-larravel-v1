<?php
namespace App\Http\Controllers;
class ReportController extends Controller {
 public function export(){ $q=\App\Support\FarmReport::query()->select('l.event_date','f.name','f.upi','l.kind','l.item','l.quantity_kg')->orderBy('l.id');return response()->streamDownload(function()use($q){$out=fopen('php://output','w');fputcsv($out,['Date','Farm','UPI','Type','Product / crop','Quantity kg']);foreach($q->cursor() as $row){$cells=array_map(function($v){$s=(string)$v;return preg_match('/^[\s]*[=+@\-]/u',$s)?"'".$s:$s;},array_values((array)$row));fputcsv($out,$cells);}fclose($out);},'soilscan-records-'.now()->format('Y-m-d').'.csv',['Content-Type'=>'text/csv; charset=UTF-8']); }
}
