<?php
namespace Tests\Feature;
use App\Models\Conversation;
use App\Models\AiSetting;
use App\Models\User;
use App\Services\ConversationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\AIService;
use Tests\TestCase;
class ChatApplicationTest extends TestCase
{
 use RefreshDatabase;
 public function test_home_and_chat_pages_render():void{$this->get('/')->assertOk()->assertSee('What’s on your mind?')->assertSee('Sign in')->assertSee('Sign up');$this->get('/chat')->assertOk()->assertSee('What’s on your mind?');}
 public function test_customer_can_start_without_an_account_and_register():void
 {
  $this->get('/')->assertOk()->assertSee('chat-input');$this->get('/register')->assertOk()->assertSee('Continue with Google');
 }
 public function test_guest_can_chat_and_signature_is_added_once():void
 {
  $this->fakeGemini('Hello there! — Eng. Ahmad Alewisi');
  $response=$this->postJson('/chat',['message'=>'Hi']);$response->assertOk()->assertJsonPath('content','Hello there!'."\n\n— Eng. Ahmad Alewisi");
  $conversation=Conversation::with('messages')->firstOrFail();$this->assertCount(2,$conversation->messages);$this->assertSame('user',$conversation->messages[0]->role);
 }
 public function test_registered_user_cannot_access_another_users_conversation():void
 {
  $alice=User::factory()->create();$bob=User::factory()->create();$conversation=Conversation::create(['user_id'=>$alice->id,'title'=>'private']);$this->actingAs($bob)->get('/chat?c='.$conversation->id)->assertNotFound();
 }
 public function test_admin_routes_require_admin_role():void
 {
  $user=User::factory()->create();$this->actingAs($user)->get('/admin')->assertForbidden();$this->post('/logout');$admin=User::factory()->create(['is_admin'=>true,'password'=>\Illuminate\Support\Facades\Hash::make('admin-login-example')]);$this->post('/login',['email'=>$admin->email,'password'=>'admin-login-example'])->assertRedirect('/chat');$this->assertAuthenticatedAs($admin);$this->get('/admin')->assertOk();$this->get('/admin/users')->assertOk();$this->get('/admin/conversations')->assertOk();
 }
 public function test_gemini_key_is_never_rendered_into_public_pages():void
 {
  config(['services.gemini.key'=>'super-secret-test-key']);$this->get('/')->assertOk()->assertDontSee('super-secret-test-key');
 }
 public function test_registration_persists_a_hashed_user_and_starts_a_session():void
 {
  AiSetting::updateOrCreate(['key'=>'registration_enabled'],['value'=>'1']);
  $this->post('/register',['name'=>'QA Account','email'=>'qa@example.test','password'=>'correct horse battery staple','password_confirmation'=>'correct horse battery staple'])->assertRedirect('/chat');
  $this->assertDatabaseHas('users',['email'=>'qa@example.test','name'=>'QA Account']);$this->assertNotSame('correct horse battery staple',User::where('email','qa@example.test')->value('password'));$this->assertAuthenticated();
 }
 public function test_owner_can_retrieve_saved_conversation_history():void
 {
  $user=User::factory()->create();$conversation=Conversation::create(['user_id'=>$user->id,'title'=>'History test']);$conversation->messages()->createMany([['role'=>'user','content'=>'Question text'],['role'=>'assistant','content'=>'Saved answer']]);
  $this->actingAs($user)->get('/chat?c='.$conversation->id)->assertOk()->assertSee('Question text')->assertSee('Saved answer');
 }
 public function test_context_window_keeps_only_the_configured_recent_messages():void
 {
  AiSetting::updateOrCreate(['key'=>'context_messages'],['value'=>'2']);$conversation=Conversation::create(['title'=>'Context test']);$conversation->messages()->createMany([['role'=>'user','content'=>'old question'],['role'=>'assistant','content'=>'old answer'],['role'=>'user','content'=>'recent question'],['role'=>'assistant','content'=>'recent answer']]);
  $context=app(ConversationService::class)->context($conversation);$this->assertCount(2,$context);$this->assertSame(['recent question','recent answer'],array_column($context,'content'));
 }
 public function test_owner_can_delete_a_conversation_and_others_cannot():void
 {
  $owner=User::factory()->create();$other=User::factory()->create();$conversation=Conversation::create(['user_id'=>$owner->id,'title'=>'Delete test']);$this->actingAs($other)->delete('/chat/'.$conversation->id)->assertNotFound();$this->assertDatabaseHas('conversations',['id'=>$conversation->id]);$this->actingAs($owner)->delete('/chat/'.$conversation->id)->assertRedirect('/chat');$this->assertDatabaseMissing('conversations',['id'=>$conversation->id]);
 }
 public function test_regenerated_response_has_one_required_signature():void
 {
  $this->fakeGemini('Updated answer — Eng. Ahmad Alewisi');
  $user=User::factory()->create();$conversation=Conversation::create(['user_id'=>$user->id,'title'=>'Regenerate test']);$conversation->messages()->createMany([['role'=>'user','content'=>'Question'],['role'=>'assistant','content'=>'Old answer'."\n\n— Eng. Ahmad Alewisi"]]);
  $response=$this->actingAs($user)->postJson('/chat/'.$conversation->id.'/regenerate');$response->assertOk()->assertJsonPath('content','Updated answer'."\n\n— Eng. Ahmad Alewisi");$this->assertSame(1,substr_count($response->json('content'),'— Eng. Ahmad Alewisi'));
 }
 public function test_login_and_logout_rotate_the_authenticated_session():void
 {
  $user=User::factory()->create(['password'=>\Illuminate\Support\Facades\Hash::make('valid-password-example')]);$this->post('/login',['email'=>$user->email,'password'=>'valid-password-example'])->assertRedirect('/chat');$this->assertAuthenticatedAs($user);$this->post('/logout')->assertRedirect('/');$this->assertGuest();
 }
 public function test_chat_endpoint_is_rate_limited():void
 {
  for($i=0;$i<12;$i++)$response=$this->postJson('/chat',['message'=>'Rate limit check']);$response->assertStatus(503);
  $this->postJson('/chat',['message'=>'Thirteenth request'])->assertStatus(429);
 }
 public function test_missing_gemini_key_returns_a_clear_configuration_message():void
 {
  config(['services.gemini.key'=>null]);$this->postJson('/chat',['message'=>'Configuration check'])->assertStatus(503)->assertJsonPath('error','AI is not configured yet. Add a Gemini API key in the admin settings.');
 }
 public function test_admin_api_key_setting_is_encrypted_at_rest_and_not_rendered():void
 {
  $admin=User::factory()->create(['is_admin'=>true]);$secret='qa-gemini-key-not-for-public';$this->actingAs($admin)->put('/admin/settings',['model'=>'gemini-3.8-flash','system_prompt'=>'QA system prompt','max_tokens'=>512,'context_messages'=>10,'temperature'=>0.4,'signature_enabled'=>'1','ai_enabled'=>'1','guest_enabled'=>'1','registration_enabled'=>'1','gemini_api_key'=>$secret])->assertRedirect();
  $this->assertDatabaseHas('ai_settings',['key'=>'gemini_api_key','is_secret'=>true]);$this->assertNotSame($secret,\Illuminate\Support\Facades\DB::table('ai_settings')->where('key','gemini_api_key')->value('value'));$this->get('/admin/settings')->assertOk()->assertDontSee($secret);
 }
 public function test_attachments_are_validated_saved_and_sent_to_gemini():void
 {
  $fake=$this->fakeGemini('Reviewed.');
  $file=\Illuminate\Http\UploadedFile::fake()->createWithContent('notes.txt','Example notes');
  $response=$this->post('/chat',['message'=>'Summarize this','attachments'=>[$file]],['Accept'=>'application/json']);
  $response->assertOk();
  $this->assertDatabaseHas('message_attachments',['name'=>'notes.txt','mime'=>'text/plain']);
  $parts=$fake->payload['contents'][0]['parts'];
  $this->assertSame('Example notes',base64_decode($parts[1]['inlineData']['data']));
  $id=$response->json('conversation_id');
  $this->get('/chat?c='.$id)->assertOk()->assertSee('notes.txt');
  $this->post('/chat',['message'=>'Explain further','conversation_id'=>$id],['Accept'=>'application/json'])->assertOk();
  $this->assertSame('text/plain',$fake->payload['contents'][0]['parts'][1]['inlineData']['mimeType']);
 }
 public function test_attachment_count_size_and_type_are_limited():void
 {
  $this->fakeGemini('Unused');
  $files=\Illuminate\Http\UploadedFile::fake();
  $this->post('/chat',['message'=>'Test','attachments'=>array_fill(0,4,$files->create('a.pdf',1,'application/pdf'))],['Accept'=>'application/json'])->assertUnprocessable();
  $this->post('/chat',['message'=>'Test','attachments'=>[$files->create('a.pdf',5121,'application/pdf')]],['Accept'=>'application/json'])->assertUnprocessable();
  $this->post('/chat',['message'=>'Test','attachments'=>[$files->create('a.exe',1,'application/x-msdownload')]],['Accept'=>'application/json'])->assertUnprocessable();
  $this->post('/chat',['message'=>'Test','attachments'=>array_fill(0,3,$files->create('a.pdf',4000,'application/pdf'))],['Accept'=>'application/json'])->assertUnprocessable();
 }
 private function fakeGemini(string $text, array $grounding = []): FakeGeminiService
 {
  config(['services.gemini.key'=>'test-key']);
  $fake=new FakeGeminiService($text, $grounding);
  $this->app->instance(AIService::class,$fake);
  return $fake;
 }

 public function test_search_sources_are_returned_but_not_stored_in_history():void
 {
  $fake=$this->fakeGemini('Tomorrow is sunny.', [
   'groundingChunks'=>[['web'=>['uri'=>'https://example.com/weather','title'=>'Weather']]],
   'searchEntryPoint'=>['renderedContent'=>'<div>Google suggestions</div>'],
  ]);
  $response=$this->postJson('/chat',['message'=>'Weather tomorrow?']);
  $response->assertOk()->assertJsonPath('sources.0.url','https://example.com/weather')
   ->assertJsonPath('search_html','<div>Google suggestions</div>');
  $this->assertEquals((object) [], $fake->payload['tools'][0]['googleSearch']);
  $message=Conversation::firstOrFail()->messages()->where('role','assistant')->firstOrFail();
  $this->assertNotNull($message->grounded_at);
  $this->assertStringNotContainsString('Tomorrow is sunny.', $message->content);
  $this->get('/chat?c='.$message->conversation_id)->assertOk()->assertSee('Refresh answer')->assertDontSee('Tomorrow is sunny.');
 }

 public function test_search_can_be_disabled_in_settings():void
 {
  AiSetting::updateOrCreate(['key'=>'web_search_enabled'],['value'=>'0']);
  $fake=$this->fakeGemini('Hello.');
  $this->postJson('/chat',['message'=>'Hi'])->assertOk();
  $this->assertArrayNotHasKey('tools',$fake->payload);
 }

 public function test_accuracy_instructions_are_added_to_saved_persona():void
 {
  AiSetting::updateOrCreate(['key'=>'system_prompt'],['value'=>'Custom persona.']);
  $fake=$this->fakeGemini('You have zero apples.');
  $this->postJson('/chat',['message'=>'If I have three apples, how many do you have?'])
   ->assertOk()->assertJsonPath('content',"You have zero apples.\n\n— Eng. Ahmad Alewisi");
  $system=$fake->payload['systemInstruction']['parts'][0]['text'];
  $this->assertStringContainsString('Custom persona.',$system);
  $this->assertStringContainsString('Resolve each pronoun',$system);
  $this->assertStringContainsString('unique initial letters',$system);
 }

 public function test_only_owner_can_refresh_web_sources():void
 {
  $owner=User::factory()->create();$other=User::factory()->create();
  $conversation=Conversation::create(['user_id'=>$owner->id,'title'=>'Weather']);
  $conversation->messages()->create(['role'=>'user','content'=>'Weather tomorrow?']);
  $message=$conversation->messages()->create(['role'=>'assistant','content'=>'Refresh this answer.','grounded_at'=>now()]);
  $this->fakeGemini('Updated weather.', ['groundingChunks'=>[['web'=>['uri'=>'https://example.com/weather','title'=>'Weather']]]]);
  $url='/chat/'.$conversation->id.'/messages/'.$message->id.'/refresh-sources';
  $this->actingAs($other)->postJson($url)->assertNotFound();
  $this->actingAs($owner)->postJson($url)->assertOk()->assertJsonPath('sources.0.url','https://example.com/weather');
 }
}

class FakeGeminiService extends AIService
{
 public array $payload = [];
 public function __construct(private string $text, private array $grounding = []) {}
 protected function send(string $key, string $model, array $payload, int $timeout): array
 {
  $this->payload=$payload;
  return ['status'=>200,'request_id'=>null,'data'=>[
   'modelVersion'=>'gemini-test',
   'candidates'=>[['content'=>['parts'=>[['text'=>$this->text]]],'groundingMetadata'=>$this->grounding]],
   'usageMetadata'=>['promptTokenCount'=>5,'candidatesTokenCount'=>3],
  ]];
 }
}
