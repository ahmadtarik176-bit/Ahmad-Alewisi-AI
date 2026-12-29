<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id', 191)->nullable()->unique();
        });
        // Registration is explicitly enabled for the new sign-up flow.
        if (DB::table('ai_settings')->where('key', 'registration_enabled')->exists()) {
            DB::table('ai_settings')->where('key', 'registration_enabled')->update(['value' => '1', 'is_secret' => false]);
        } else {
            DB::table('ai_settings')->insert(['key' => 'registration_enabled', 'value' => '1', 'is_secret' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn('google_id');
        });
    }
};
