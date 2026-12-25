<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('users',function(Blueprint $t){$t->boolean('is_admin')->default(false);$t->boolean('is_blocked')->default(false);$t->unsignedInteger('daily_limit')->nullable();});
  Schema::create('conversations',function(Blueprint $t){$t->id();$t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();$t->string('guest_token',64)->nullable()->index();$t->string('title',100);$t->timestamps();$t->index(['user_id','updated_at']);});
  Schema::create('messages',function(Blueprint $t){$t->id();$t->foreignId('conversation_id')->constrained()->cascadeOnDelete();$t->enum('role',['user','assistant']);$t->longText('content');$t->unsignedInteger('prompt_tokens')->nullable();$t->unsignedInteger('completion_tokens')->nullable();$t->timestamps();$t->index(['conversation_id','id']);});
  Schema::create('ai_settings',function(Blueprint $t){$t->id();$t->string('key')->unique();$t->longText('value')->nullable();$t->boolean('is_secret')->default(false);$t->timestamps();});
  Schema::create('usage_logs',function(Blueprint $t){$t->id();$t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();$t->foreignId('conversation_id')->nullable()->constrained()->nullOnDelete();$t->string('model')->nullable();$t->unsignedInteger('prompt_tokens')->nullable();$t->unsignedInteger('completion_tokens')->nullable();$t->string('status',20);$t->string('error_code')->nullable();$t->timestamps();$t->index(['user_id','created_at']);});
 }
 public function down():void {Schema::dropIfExists('usage_logs');Schema::dropIfExists('ai_settings');Schema::dropIfExists('messages');Schema::dropIfExists('conversations');Schema::table('users',function(Blueprint $t){$t->dropColumn(['is_admin','is_blocked','daily_limit']);});}
};
