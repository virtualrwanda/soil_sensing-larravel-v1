<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};
return new class extends Migration {
 public function up():void {
 Schema::table('readings',fn(Blueprint $t)=>$t->foreignId('farm_id')->nullable()->constrained('farms')->restrictOnDelete());
 DB::statement('UPDATE readings SET farm_id = (SELECT farm_id FROM devices WHERE devices.id = readings.device_id) WHERE farm_id IS NULL');
 Schema::table('devices',fn(Blueprint $t)=>$t->unsignedBigInteger('reading_floor_id')->default(0));
 Schema::create('device_assignments',function(Blueprint $t){$t->id();$t->foreignId('device_id')->constrained()->restrictOnDelete();$t->foreignId('farm_id')->constrained()->restrictOnDelete();$t->dateTime('started_at');$t->dateTime('ended_at')->nullable();$t->unsignedBigInteger('reading_floor_id')->default(0);});
 DB::table('devices')->orderBy('id')->chunkById(500,function($rows){foreach($rows as $row)DB::table('device_assignments')->insert(['device_id'=>$row->id,'farm_id'=>$row->farm_id,'started_at'=>$row->created_at??now(),'reading_floor_id'=>0]);});
 }
 public function down():void {Schema::dropIfExists('device_assignments');Schema::table('devices',fn(Blueprint $t)=>$t->dropColumn('reading_floor_id'));Schema::table('readings',function(Blueprint $t){$t->dropConstrainedForeignId('farm_id');});}
};
