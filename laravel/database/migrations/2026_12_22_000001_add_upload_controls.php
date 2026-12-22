<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('devices',function(Blueprint $t){$t->boolean('upload_enabled')->default(true);$t->dateTime('last_config_request_at')->nullable();});}
 public function down():void {Schema::table('devices',fn(Blueprint $t)=>$t->dropColumn(['upload_enabled','last_config_request_at']));}
};
