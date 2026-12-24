<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class ExportPostgres extends Command {
 protected $signature='soil:export-postgres {--source=mysql : Source Laravel connection}';
 protected $description='Export existing records to a private PostgreSQL SQL file after running PostgreSQL migrations';
 public function handle():int {
 $source=$this->option('source');if(!in_array($source,['mysql','sqlite','pgsql'],true)){$this->error('Unsupported connection');return 1;}
 $dir=storage_path('app/private');if(!is_dir($dir))mkdir($dir,0700,true);$path=$dir.'/postgres-transfer-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.sql';$f=null;
 try{$db=DB::connection($source);$db->getPdo();$f=fopen($path,'x');if(!$f)throw new \RuntimeException();fwrite($f,"-- Private SoilScan data. Import into a freshly migrated EMPTY PostgreSQL database.\nBEGIN;\nSET standard_conforming_strings = on;\n");
 $tables=['users','password_reset_tokens','farms','devices','device_assignments','readings','farm_logs'];$total=0;
 foreach($tables as $table){$count=0;$db->table($table)->orderBy($table==='password_reset_tokens'?'email':'id')->chunk(500,function($rows)use($f,$table,&$count){foreach($rows as $row){$values=[];$cols=[];foreach((array)$row as $key=>$value){$cols[]='"'.$key.'"';if($value===null)$values[]='NULL';elseif($table==='devices'&&$key==='enabled')$values[]=$value?'TRUE':'FALSE';else $values[]="'".str_replace("'","''",(string)$value)."'";}fwrite($f,'INSERT INTO "'.$table.'" ('.implode(',',$cols).') VALUES ('.implode(',',$values).");\n");$count++;}});
 if($table!=='password_reset_tokens')fwrite($f,"SELECT setval(pg_get_serial_sequence('".$table."','id'), COALESCE((SELECT MAX(id) FROM \"".$table."\"),1), EXISTS(SELECT 1 FROM \"".$table."\"));\n");$this->line($table.': '.$count.' rows');$total+=$count;}
 fwrite($f,"COMMIT;\n");fclose($f);$this->info('Exported '.$total.' rows to '.$path);$this->warn('Contains personal data and password/device hashes. Keep private; do not commit or upload publicly. Import with psql --set ON_ERROR_STOP=on --file=FILE using a secure database connection.');return 0;
 }catch(\Throwable $e){if(is_resource($f))fclose($f);if(is_file($path))unlink($path);$this->error('Export failed; partial file removed. Check the source database is running and configured. Credentials were not printed.');return 1;}
 }
}
