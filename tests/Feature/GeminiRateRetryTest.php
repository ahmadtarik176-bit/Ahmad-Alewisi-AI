<?php

namespace Tests\Feature;

use App\Services\AIService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class GeminiRateRetryTest extends TestCase
{
    use RefreshDatabase;

    private function service(array $responses): ScriptedGeminiService
    {
        config(['services.gemini.key' => 'test-key']);
        return new ScriptedGeminiService($responses);
    }

    private function limited(array $details = [], ?string $retryAfter = null): array
    {
        return ['status' => 429, 'request_id' => null, 'retry_after' => $retryAfter,
            'data' => ['error' => ['status' => 'RESOURCE_EXHAUSTED', 'details' => $details]]];
    }

    private function success(): array
    {
        return ['status' => 200, 'request_id' => null,
            'data' => ['candidates' => [['content' => ['parts' => [['text' => 'Hello.']]]]]]];
    }

    public function test_temporary_limit_is_retried_and_provider_delay_is_respected(): void
    {
        $ai = $this->service([
            $this->limited([['@type' => 'type.googleapis.com/google.rpc.RetryInfo', 'retryDelay' => '5s']], '6'),
            $this->success(),
        ]);
        $answer = $ai->reply([['role' => 'user', 'content' => 'Hi']]);
        $this->assertSame("Hello.\n\n— Eng. Ahmad Alewisi", $answer['content']);
        $this->assertSame(2, $ai->calls);
        $this->assertCount(1, $ai->waits);
        $this->assertGreaterThanOrEqual(6, $ai->waits[0]);
    }

    public function test_retries_are_limited_to_two_additional_requests(): void
    {
        $ai = $this->service(array_fill(0, 3, $this->limited()));
        try {
            $ai->reply([['role' => 'user', 'content' => 'Hi']]);
            $this->fail('Expected a rate limit error.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('temporarily rate limited', $error->getMessage());
        }
        $this->assertSame(3, $ai->calls);
        $this->assertCount(2, $ai->waits);
    }

    public function test_daily_quota_is_not_retried(): void
    {
        $ai = $this->service([$this->limited([['@type' => 'type.googleapis.com/google.rpc.QuotaFailure',
            'violations' => [['quotaId' => 'GenerateRequestsPerDayPerProjectPerModel']]]])]);
        try {
            $ai->reply([['role' => 'user', 'content' => 'Hi']]);
            $this->fail('Expected a daily quota error.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('daily quota', $error->getMessage());
        }
        $this->assertSame(1, $ai->calls);
        $this->assertSame([], $ai->waits);
    }

    public function test_a_generic_mention_of_daily_limits_does_not_block_a_retry(): void
    {
        $limited = $this->limited([['violations' => [['quotaId' => 'RequestsPerMinutePerProject']]]]);
        $limited['data']['error']['message'] = 'Rate limit exceeded. Check daily usage in AI Studio.';
        $ai = $this->service([$limited, $this->success()]);
        $this->assertStringContainsString('Hello.', $ai->reply([['role' => 'user', 'content' => 'Hi']])['content']);
        $this->assertSame(2, $ai->calls);
    }

    public function test_long_provider_delay_and_zero_quota_are_not_retried(): void
    {
        foreach ([
            $this->limited([], '60'),
            $this->limited([['violations' => [['quotaValue' => '0']]]]),
        ] as $response) {
            $ai = $this->service([$response]);
            try {
                $ai->reply([['role' => 'user', 'content' => 'Hi']]);
                $this->fail('Expected a quota error.');
            } catch (RuntimeException $error) {
                $this->assertSame(1, $ai->calls);
                $this->assertSame([], $ai->waits);
            }
        }
    }
}

class ScriptedGeminiService extends AIService
{
    public int $calls = 0;
    public array $waits = [];

    public function __construct(private array $responses) {}

    protected function send(string $key, string $model, array $payload, int $timeout): array
    {
        $this->calls++;
        if (!$this->responses) throw new \LogicException('Unexpected extra request.');
        return array_shift($this->responses);
    }

    protected function pause(float $seconds): void
    {
        $this->waits[] = $seconds;
    }
}
