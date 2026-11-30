<?php
declare(strict_types=1);

// DeepSeek's API is OpenAI-compatible. Only deepseek-flash reads images.
function ai_deepseek(string $prompt, ?string $jpegB64, string $model, string $apiKey, array $schema): string
{
    return ai_openai($prompt, $jpegB64, $model, $apiKey, $schema, 'https://api.deepseek.com/chat/completions', 'DeepSeek');
}
