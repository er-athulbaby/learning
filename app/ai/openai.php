<?php
declare(strict_types=1);

function ai_openai(string $prompt, ?string $jpegB64, string $model, string $apiKey, array $schema): string
{
    $content = [['type' => 'text', 'text' => $prompt]];
    if ($jpegB64 !== null) {
        $content[] = ['type' => 'image_url', 'image_url' => ['url' => 'data:image/jpeg;base64,' . $jpegB64]];
    }
    $data = http_post_json('https://api.openai.com/v1/chat/completions', ['Authorization: Bearer ' . $apiKey], [
        'model' => $model,
        'messages' => [['role' => 'user', 'content' => $content]],
        'response_format' => ['type' => 'json_object'],
    ]);
    $text = $data['choices'][0]['message']['content'] ?? null;
    if (!is_string($text)) throw new RuntimeException('Empty reply from OpenAI.');
    return $text;
}
