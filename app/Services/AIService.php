<?php
namespace App\Services;

use App\Models\AiSetting;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class AIService
{
    private const FALLBACK_MODEL = 'gemini-3.5-flash-lite';
    private const MAX_RATE_RETRIES = 2;
    private const MAX_RETRY_WAIT = 8;

    public function reply(array $messages): array
    {
        set_time_limit(70);
        $key = config('services.gemini.key') ?: AiSetting::get('gemini_api_key');
        if (!$key) throw new RuntimeException('AI is not configured yet. Add a Gemini API key in the admin settings.');

        $system = trim((string) AiSetting::get('system_prompt', config('ai.system_prompt')))
            ."\n\n".config('ai.accuracy_instructions');
        $configuredModel = AiSetting::get('model', config('ai.model'));
        $legacyModels = ['gemini-2.5-flash', 'gemini-2.5-flash-lite', 'gemini-2.5-pro'];
        $model = str_starts_with($configuredModel, 'gpt-') || in_array($configuredModel, $legacyModels, true)
            ? config('ai.model')
            : $configuredModel;

        $contents = [];
        foreach ($messages as $message) {
            if (!isset($message['role'], $message['content']) || $message['role'] === 'system') continue;
            $role = $message['role'] === 'assistant' ? 'model' : 'user';
            $text = (string) $message['content'];
            $last = array_key_last($contents);
            if ($last !== null && $contents[$last]['role'] === $role) {
                $contents[$last]['parts'][0]['text'] .= "\n\n".$text;
            } else {
                $contents[] = ['role' => $role, 'parts' => [['text' => $text]]];
                $last = array_key_last($contents);
            }
            if ($role === 'user') foreach ($message['media'] ?? [] as $part) $contents[$last]['parts'][] = $part;
        }
        if (!$contents) throw new RuntimeException('There is no conversation content to send to Gemini.');

        $payload = [
            'systemInstruction' => ['parts' => [['text' => $system]]],
            'contents' => $contents,
            'generationConfig' => [
                'maxOutputTokens' => (int) AiSetting::get('max_tokens', config('ai.max_tokens')),
                'temperature' => (float) AiSetting::get('temperature', config('ai.temperature')),
            ],
        ];
        if ((bool) AiSetting::get('web_search_enabled', true)) {
            $payload['tools'] = [['googleSearch' => (object) []]];
        }

        $deadline = microtime(true) + 60;
        $retries = self::MAX_RATE_RETRIES;
        try {
            $result = $this->sendWithRateRetries($key, $model, $payload, 35, $deadline, $retries);
        } catch (RuntimeException $error) {
            if ($model === self::FALLBACK_MODEL || !in_array($error->getCode(), [6, 28, 35], true)) throw $error;
            Log::notice('Gemini primary model connection failed; trying fallback model', [
                'primary_model' => $model,
                'fallback_model' => self::FALLBACK_MODEL,
                'curl_errno' => $error->getCode(),
            ]);
            $model = self::FALLBACK_MODEL;
            $result = $this->sendWithRateRetries($key, $model, $payload, 20, $deadline, $retries);
        }
        if ($result['status'] === 503 && $model !== self::FALLBACK_MODEL) {
            Log::notice('Gemini primary model is unavailable; trying fallback model', [
                'primary_model' => $model,
                'fallback_model' => self::FALLBACK_MODEL,
            ]);
            $model = self::FALLBACK_MODEL;
            $result = $this->sendWithRateRetries($key, $model, $payload, 20, $deadline, $retries);
        }

        if ($result['status'] < 200 || $result['status'] >= 300) {
            $status = $result['status'];
            $providerCode = $result['data']['error']['status'] ?? null;
            Log::warning('Gemini chat request was rejected', [
                'http_status' => $status,
                'provider_code' => is_string($providerCode) ? $providerCode : null,
                'request_id' => $result['request_id'],
                'model' => $model,
                'quota_limits' => $status === 429 ? $this->quotaDiagnostics($result) : [],
                'retry_after_seconds' => $status === 429 ? $this->providerRetryDelay($result) : null,
            ]);
            $message = match ($status) {
                400 => 'Gemini rejected the request. Check the model name and generation settings.',
                401, 403 => 'Gemini rejected the API key or its permissions. Check the key and Gemini API access.',
                404 => 'The Gemini model was not found or is unavailable to this API key. Check the model name.',
                429 => match ($this->hardQuotaLimit($result)) {
                    'daily' => 'Gemini has reached its daily quota. Check Google AI Studio usage or try again after the quota resets.',
                    'zero' => 'Gemini has no available quota for this request. Check Google AI Studio project limits and billing.',
                    default => 'Gemini is temporarily rate limited. Please try again later or check Google AI Studio usage.',
                },
                503 => 'Gemini is temporarily overloaded on the selected and fallback models. Please try again later.',
                default => "Gemini returned HTTP {$status}. Check the Laravel log for its request ID and error code.",
            };
            throw new RuntimeException($message);
        }

        $data = $result['data'];
        $text = collect($data['candidates'][0]['content']['parts'] ?? [])
            ->pluck('text')->filter(fn ($part) => is_string($part))->implode('');
        if (trim($text) === '') throw new RuntimeException('Gemini returned an empty response. The prompt may have been blocked by safety filters.');

        $signature = (bool) AiSetting::get('signature_enabled', true) ? "\n\n— Eng. Ahmad Alewisi" : '';
        $text = preg_replace('/(?:\R?\s*— Eng\. Ahmad Alewisi\s*)+$/u', '', $text);
        $usage = $data['usageMetadata'] ?? [];
        $grounding = $data['candidates'][0]['groundingMetadata'] ?? [];
        $sources = [];
        foreach ($grounding['groundingChunks'] ?? [] as $chunk) {
            $url = $chunk['web']['uri'] ?? null;
            if (!is_string($url) || !filter_var($url, FILTER_VALIDATE_URL) || strtolower(parse_url($url, PHP_URL_SCHEME) ?? '') !== 'https') continue;
            $sources[$url] = ['url' => $url, 'title' => (string) ($chunk['web']['title'] ?? $url)];
        }

        return [
            'content' => rtrim($text).$signature,
            'model' => $data['modelVersion'] ?? $model,
            'prompt_tokens' => $usage['promptTokenCount'] ?? null,
            'completion_tokens' => $usage['candidatesTokenCount'] ?? null,
            'grounded' => !empty($grounding),
            'sources' => array_values($sources),
            'search_html' => is_string($grounding['searchEntryPoint']['renderedContent'] ?? null) ? $grounding['searchEntryPoint']['renderedContent'] : null,
        ];
    }

    private function sendWithRateRetries(string $key, string $model, array $payload, int $timeout, float $deadline, int &$retries): array
    {
        while (true) {
            $remaining = (int) floor($deadline - microtime(true));
            if ($remaining < 1) throw new RuntimeException('Gemini request timed out. Please try again later.');
            $result = $this->send($key, $model, $payload, min($timeout, $remaining));
            if ($result['status'] !== 429 || $retries === 0 || $this->hardQuotaLimit($result) !== null) return $result;

            $backoff = 2 ** (self::MAX_RATE_RETRIES - $retries + 1);
            $delay = max($backoff, $this->providerRetryDelay($result)) + random_int(0, 250) / 1000;
            // Do not retry earlier than Google requests or hold the request open indefinitely.
            if ($delay > self::MAX_RETRY_WAIT || $delay + 1 >= $deadline - microtime(true)) return $result;

            $retries--;
            Log::notice('Retrying rate-limited Gemini request', ['model' => $model, 'wait_seconds' => $delay, 'retries_remaining' => $retries]);
            $this->pause($delay);
        }
    }

    private function hardQuotaLimit(array $result): ?string
    {
        $error = $result['data']['error'] ?? [];
        $identifiers = [];
        $message = is_string($error['message'] ?? null) ? $error['message'] : '';
        $zero = false;
        foreach ($error['details'] ?? [] as $detail) {
            foreach ($detail['violations'] ?? [] as $violation) {
                foreach (['quotaId', 'quotaMetric', 'description'] as $key) {
                    if (is_string($violation[$key] ?? null)) $identifiers[] = $violation[$key];
                }
                if (isset($violation['quotaValue']) && (string) $violation['quotaValue'] === '0') $zero = true;
            }
            $metadata = $detail['metadata'] ?? [];
            foreach (['quotaId', 'quota_id', 'quotaLimit', 'quota_limit', 'quotaMetric', 'quota_metric'] as $key) {
                if (is_string($metadata[$key] ?? null)) $identifiers[] = $metadata[$key];
            }
            foreach (['quota_limit_value', 'quotaLimitValue'] as $key) {
                if (isset($metadata[$key]) && (string) $metadata[$key] === '0') $zero = true;
            }
        }
        if (preg_match('/per[\s_-]*day|daily|\brpd\b/i', implode(' ', $identifiers))
            || preg_match('/(?:requests|tokens|quota|limit)[\s_-]*per[\s_-]*day|daily\s+(?:quota|limit)\s+(?:has been\s+)?exceeded|exceeded\s+(?:the\s+)?daily\s+(?:quota|limit)/i', $message)) return 'daily';
        if ($zero || preg_match('/\blimit\s*[:=]\s*0\b/i', $message)) return 'zero';
        return null;
    }

    private function quotaDiagnostics(array $result): array
    {
        $limits = [];
        foreach ($result['data']['error']['details'] ?? [] as $detail) {
            foreach ($detail['violations'] ?? [] as $violation) {
                $limits[] = [
                    'id' => $this->safeQuotaValue($violation['quotaId'] ?? null),
                    'metric' => $this->safeQuotaValue($violation['quotaMetric'] ?? null),
                    'value' => $this->safeQuotaValue($violation['quotaValue'] ?? null),
                ];
            }
            $metadata = $detail['metadata'] ?? [];
            if (isset($metadata['quota_limit']) || isset($metadata['quota_metric'])) {
                $limits[] = [
                    'id' => $this->safeQuotaValue($metadata['quota_limit'] ?? null),
                    'metric' => $this->safeQuotaValue($metadata['quota_metric'] ?? null),
                    'value' => $this->safeQuotaValue($metadata['quota_limit_value'] ?? null),
                ];
            }
        }
        return array_slice($limits, 0, 10);
    }

    private function safeQuotaValue(mixed $value): ?string
    {
        if (!is_string($value) && !is_int($value)) return null;
        $value = (string) $value;
        return preg_match('/\A[a-zA-Z0-9_.\/-]{1,180}\z/', $value) ? $value : null;
    }

    private function providerRetryDelay(array $result): float
    {
        $delay = 0.0;
        $header = $result['retry_after'] ?? null;
        if (is_string($header) && ctype_digit(trim($header))) {
            $delay = (float) trim($header);
        } elseif (is_string($header) && ($date = strtotime($header)) !== false) {
            $delay = max(0, $date - time());
        }
        foreach ($result['data']['error']['details'] ?? [] as $detail) {
            if (!str_ends_with((string) ($detail['@type'] ?? ''), '/google.rpc.RetryInfo')) continue;
            $value = $detail['retryDelay'] ?? null;
            if (is_string($value) && preg_match('/^(\d+(?:\.\d{1,9})?)s$/', $value, $match)) {
                $delay = max($delay, (float) $match[1]);
            }
        }
        return $delay;
    }

    protected function pause(float $seconds): void
    {
        usleep((int) ceil($seconds * 1_000_000));
    }

    protected function send(string $key, string $model, array $payload, int $timeout): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('PHP cURL is not enabled. Enable the cURL extension and restart PHP.');
        }

        $encodedPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if (!is_string($encodedPayload)) throw new RuntimeException('Could not encode the Gemini request.');

        $handle = curl_init('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($model).':generateContent');
        if ($handle === false) throw new RuntimeException('PHP cURL could not initialize the Gemini request.');
        $retryAfter = null;
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $encodedPayload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: '.$key],
            CURLOPT_HEADERFUNCTION => function ($handle, string $line) use (&$retryAfter): int {
                if (str_starts_with($line, 'HTTP/')) $retryAfter = null;
                if (stripos($line, 'Retry-After:') === 0) $retryAfter = trim(substr($line, 12));
                return strlen($line);
            },
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2,
        ]);

        $body = curl_exec($handle);
        if ($body === false) {
            $error = curl_error($handle);
            $errno = curl_errno($handle);
            curl_close($handle);
            Log::warning('Could not connect to Gemini', ['model' => $model, 'curl_errno' => $errno, 'curl_error' => $error]);
            throw new RuntimeException('Could not connect to Gemini. Check your internet connection and allow access to generativelanguage.googleapis.com, then try again.', $errno);
        }

        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        return [
            'status' => $status,
            'data' => json_decode($body, true) ?: [],
            'request_id' => null,
            'retry_after' => $retryAfter,
        ];
    }

}
