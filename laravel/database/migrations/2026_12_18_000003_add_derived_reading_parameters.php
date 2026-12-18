<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('readings',function(Blueprint $t){$t->json('derived_parameters')->nullable();$t->string('calculation_version',30)->nullable();});}
 public function down():void {Schema::table('readings',fn(Blueprint $t)=>$t->dropColumn(['derived_parameters','calculation_version']));}
};
