<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('farms',function(Blueprint $t){$t->string('upi',80)->nullable()->index();$t->string('district')->nullable();$t->string('sector')->nullable();$t->string('cell')->nullable();$t->string('village')->nullable();$t->double('parcel_area_m2')->nullable();$t->json('parcel_boundary')->nullable();$t->string('parcel_source')->nullable();});}
 public function down():void {Schema::table('farms',fn(Blueprint $t)=>$t->dropColumn(['upi','district','sector','cell','village','parcel_area_m2','parcel_boundary','parcel_source']));}
};
