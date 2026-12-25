<?php

namespace Database\Seeders;

use App\Models\AiSetting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ([
            'ai_enabled' => '1', 'guest_enabled' => (string) (int) config('ai.guest_enabled'), 'registration_enabled' => (string) (int) config('ai.registration_enabled'),
            'signature_enabled' => '1', 'model' => config('ai.model'),
            'max_tokens' => (string) config('ai.max_tokens'),
            'context_messages' => (string) config('ai.context_messages'),
            'temperature' => (string) config('ai.temperature'),
            'system_prompt' => config('ai.system_prompt'),
        ] as $key => $value) {
            AiSetting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
