<?php
declare(strict_types=1);

function ai_gemini(string $prompt, ?string $jpegB64, string $model, string $apiKey, array $schema): string
{
    $parts = [['text' => $prompt]];
    if ($jpegB64 !== null) $parts[] = ['inline_data' => ['mime_type' => 'image/jpeg', 'data' => $jpegB64]];
    $model = preg_replace('#^models/#', '', $model);
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';
    $data = http_post_json($url, ['x-goog-api-key: ' . $apiKey], [
        'contents' => [['role' => 'user', 'parts' => $parts]],
        'generationConfig' => ['responseMimeType' => 'application/json'],
    ]);
    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!is_string($text)) throw new RuntimeException('Empty reply from Gemini.');
    return $text;
}
