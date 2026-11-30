<?php
declare(strict_types=1);

const AI_PROVIDERS = ['claude' => 'Claude (Anthropic)', 'openai' => 'OpenAI', 'gemini' => 'Google Gemini', 'deepseek' => 'DeepSeek'];

function ai_config(): array
{
    $p = (string)setting('ai_provider', 'claude');
    $model = trim((string)setting("model_$p", '')) ?: ($p === 'claude' ? 'claude-opus-5-5' : '');
    $key = (string)setting("key_$p", '');
    if (!isset(AI_PROVIDERS[$p]) || $model === '' || $key === '') {
        throw new RuntimeException('AI marking is not set up yet (Settings → AI marking).');
    }
    return ['provider' => $p, 'model' => $model, 'key' => $key];
}

function ai_complete(array $cfg, string $prompt, ?string $jpegB64, array $schema): string
{
    return match ($cfg['provider']) {
        'claude' => ai_claude($prompt, $jpegB64, $cfg['model'], $cfg['key'], $schema),
        'openai' => ai_openai($prompt, $jpegB64, $cfg['model'], $cfg['key'], $schema),
        'gemini' => ai_gemini($prompt, $jpegB64, $cfg['model'], $cfg['key'], $schema),
        'deepseek' => ai_deepseek($prompt, $jpegB64, $cfg['model'], $cfg['key'], $schema),
    };
}

/** POST JSON, return decoded JSON. Error messages never include the request headers (API key). */
function http_post_json(string $url, array $headers, array $body): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 150,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $headers),
        CURLOPT_POSTFIELDS => json_encode($body, JSON_THROW_ON_ERROR),
    ]);
    $resp = curl_exec($ch);
    if ($resp === false) throw new RuntimeException('Network error: ' . curl_error($ch));
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $data = json_decode((string)$resp, true);
    if ($code < 200 || $code >= 300) {
        throw new RuntimeException("Provider returned HTTP $code: " . mb_substr((string)($data['error']['message'] ?? $resp), 0, 300));
    }
    if (!is_array($data)) throw new RuntimeException('Provider reply was not JSON.');
    return $data;
}
