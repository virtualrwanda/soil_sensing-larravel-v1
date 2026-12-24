<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FieldRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_boundary_area_is_calculated_on_server_and_saved_for_map(): void
    {
        $user = User::factory()->create();
        $ring = [[30,-2],[30.001,-2],[30.001,-2.001],[30,-2.001],[30,-2]];
        $this->actingAs($user)->get('/dashboard/farms')->assertOk()->assertSee('Detect my location')->assertSee('Add boundary point')->assertSee('farm-location.js');
        $this->post('/farm', [
            'name'=>'Measured field', 'crop_code'=>'BEAN', 'latitude'=>-2, 'longitude'=>30,
            'size_ha'=>999, 'field_boundary'=>json_encode(['type'=>'Polygon','coordinates'=>[$ring]]),
        ])->assertSessionHasNoErrors()->assertRedirect();
        $farm = DB::table('farms')->first();
        $this->assertEqualsWithDelta(1.23568, $farm->size_ha, 0.001);
        $this->assertSame($ring, json_decode($farm->parcel_boundary, true)['coordinates'][0]);
        $this->assertStringContainsString('not registry verified', $farm->parcel_source);
        $this->assertNull($farm->altitude);
        $this->assertSame($user->id, (int)$farm->user_id);
    }

    public function test_invalid_and_crossed_boundaries_do_not_create_a_farm(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (['null','"invalid"','{"type":"Polygon","coordinates":"invalid"}',json_encode(['type'=>'Polygon','coordinates'=>[[[30,-2],[30.001,-2.001],[30,-2.001],[30.001,-2],[30,-2]]]])] as $boundary) {
            $this->post('/farm', ['name'=>'Invalid','crop_code'=>'BEAN','latitude'=>-2,'longitude'=>30,'size_ha'=>1,'field_boundary'=>$boundary])->assertSessionHasErrors('field_boundary');
        }
        $this->assertDatabaseCount('farms', 0);
    }
}
