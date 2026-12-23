<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
class ApiPathTest extends TestCase {
 use RefreshDatabase;
 public function test_canonical_and_legacy_device_endpoints_are_registered():void {
 foreach(['/api','/api/api'] as $prefix){$this->getJson($prefix.'/device/config?serial=unknown')->assertUnauthorized();$this->postJson($prefix.'/device/heartbeat',['serial'=>'unknown'])->assertUnauthorized();$this->postJson($prefix.'/readings',['serial'=>'unknown','ph'=>6])->assertUnauthorized();}
 }
}
