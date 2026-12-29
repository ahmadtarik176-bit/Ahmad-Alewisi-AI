<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_signup_shows_a_clear_message_when_registration_is_disabled(): void
    {
        \App\Models\AiSetting::updateOrCreate(['key'=>'registration_enabled'],['value'=>'0']);
        $this->get('/register')->assertOk()->assertSee('Create your account')
            ->assertSee('New account registration is currently disabled.');
        $this->post('/register',['name'=>'Test','email'=>'test@example.com','password'=>'1234','password_confirmation'=>'1234'])
            ->assertRedirect('/register')->assertSessionHasErrors('registration');
        $this->assertDatabaseMissing('users',['email'=>'test@example.com']);
    }

    private function configureGoogle(): void
    {
        config(['services.google.client_id'=>'test-client','services.google.client_secret'=>'test-secret',
            'services.google.redirect'=>'http://localhost/auth/google/callback']);
        Http::fake([
            'oauth2.googleapis.com/token'=>Http::response(['access_token'=>'test-token']),
            'openidconnect.googleapis.com/v1/userinfo'=>Http::response([
                'sub'=>'google-subject-1','email'=>'person@example.com','email_verified'=>true,'name'=>'Test Person',
            ]),
        ]);
    }

    public function test_google_creates_an_account_and_claims_guest_history(): void
    {
        $this->configureGoogle();
        $guestToken=str_repeat('a',64);
        $conversation=Conversation::create(['guest_token'=>$guestToken,'title'=>'Guest chat']);
        $response=$this->withSession(['guest_token'=>$guestToken])->get('/auth/google?intent=signup');
        $response->assertRedirect();
        $state=session('google_oauth.state');
        $this->assertNotEmpty($state);
        $this->assertStringContainsString('code_challenge_method=S256',$response->headers->get('Location'));
        $this->get('/auth/google/callback?'.http_build_query(['state'=>$state,'code'=>'test-code']))->assertRedirect('/chat');
        $user=User::where('google_id','google-subject-1')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame($user->id,$conversation->fresh()->user_id);
        $this->assertNull($conversation->fresh()->guest_token);
    }

    public function test_invalid_state_never_exchanges_a_code(): void
    {
        $this->configureGoogle();
        $this->get('/auth/google');
        $this->get('/auth/google/callback?state=wrong&code=test-code')->assertRedirect('/login');
        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_google_signin_does_not_create_a_new_account(): void
    {
        $this->configureGoogle();
        $this->get('/auth/google?intent=signin');
        $this->get('/auth/google/callback?'.http_build_query(['state'=>session('google_oauth.state'),'code'=>'test-code']))
            ->assertRedirect('/register');
        $this->assertGuest();
        $this->assertDatabaseMissing('users',['email'=>'person@example.com']);
    }

    public function test_existing_email_is_not_automatically_linked(): void
    {
        $this->configureGoogle();
        $user=User::factory()->create(['email'=>'person@example.com']);
        $this->get('/auth/google');
        $this->get('/auth/google/callback?'.http_build_query(['state'=>session('google_oauth.state'),'code'=>'test-code']))->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);
    }

    public function test_authenticated_user_can_connect_a_matching_google_account(): void
    {
        $this->configureGoogle();
        $user=User::factory()->create(['email'=>'person@example.com']);
        $this->actingAs($user)->post('/profile/connect-google')->assertRedirect();
        $this->get('/auth/google/callback?'.http_build_query(['state'=>session('google_oauth.state'),'code'=>'test-code']))->assertRedirect('/profile');
        $this->assertSame('google-subject-1',$user->fresh()->google_id);
    }
}
