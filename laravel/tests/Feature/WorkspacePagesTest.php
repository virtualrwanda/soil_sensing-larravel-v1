<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
class WorkspacePagesTest extends TestCase {
 use RefreshDatabase;
 public function test_navigation_uses_separate_authenticated_pages():void {
 $this->actingAs(User::factory()->create());
 foreach(['sensors'=>'Soil & sensors','crops'=>'Your crops','fertilizer'=>'Fertilizer records','insights'=>'Helpful insights','farms'=>'Farms & field records'] as $page=>$title)$this->get('/dashboard/'.$page)->assertOk()->assertSee($title)->assertSee(url('/dashboard/'.$page),false);
 $this->get('/dashboard')->assertOk()->assertDontSee('name="serial"',false)->assertDontSee('Fertilizer register');
 $this->get('/dashboard/farms')->assertSee('name="crop_code"',false)->assertDontSee('Soil moisture trend');
 $this->get('/dashboard/unknown')->assertNotFound();
 }
}
