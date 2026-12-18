<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
class AuthPagesTest extends TestCase {
 use RefreshDatabase;
 public function test_dedicated_pages_and_signup_work():void {$this->get('/login')->assertOk()->assertSee('Welcome back.');$this->get('/register')->assertOk()->assertSee('Create your workspace')->assertSee('password_confirmation');$this->get('/signup')->assertRedirect('/register');$this->post('/register',['name'=>'Farmer','email'=>'farmer@example.com','password'=>'secure-password-2026','password_confirmation'=>'secure-password-2026'])->assertRedirect('/');$this->assertAuthenticated();$this->get('/login')->assertRedirect('/dashboard');$this->get('/register')->assertRedirect('/dashboard');}
 public function test_invalid_login_keeps_email_but_never_password():void {$this->from('/login')->post('/login',['email'=>'wrong@example.com','password'=>'wrong-password'])->assertRedirect('/login')->assertSessionHasErrors('email')->assertSessionHasInput('email','wrong@example.com')->assertSessionMissing('_old_input.password');$this->assertGuest();}
 public function test_login_and_logout_work():void {$u=User::factory()->create(['password'=>Hash::make('secure-password-2026')]);$this->post('/login',['email'=>$u->email,'password'=>'secure-password-2026'])->assertRedirect('/');$this->assertAuthenticatedAs($u);$this->post('/logout')->assertRedirect('/');$this->assertGuest();}
}
