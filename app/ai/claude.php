<?php
declare(strict_types=1);

use Anthropic\Client;
use Anthropic\Messages\JSONOutputFormat;
use Anthropic\Messages\OutputConfig;
use Anthropic\RequestOptions;

function ai_claude(string $prompt, ?string $jpegB64, string $model, string $apiKey, array $schema): string
{
    $client = new Client(apiKey: $apiKey, requestOptions: RequestOptions::with(maxRetries: 1, transporter: new \GuzzleHttp\Client(['timeout' => 150, 'connect_timeout' => 15])));
    $content = [];
    if ($jpegB64 !== null) {
        $content[] = ['type' => 'image', 'source' => ['type' => 'base64', 'mediaType' => 'image/jpeg', 'data' => $jpegB64]];
    }
    $content[] = ['type' => 'text', 'text' => $prompt];

    $message = $client->messages->create(
        model: $model,
        maxTokens: 16000,
        messages: [['role' => 'user', 'content' => $content]],
        outputConfig: OutputConfig::with(format: JSONOutputFormat::with(schema: $schema)),
    );
    if ($message->stopReason === 'refusal') throw new RuntimeException('Claude declined to answer this request.');
    foreach ($message->content as $block) {
        if ($block->type === 'text') return $block->text;
    }
    throw new RuntimeException('Empty reply from Claude.');
}
