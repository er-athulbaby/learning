<?php
// Usage: php tools/ai-smoke.php <claude|openai|gemini|deepseek> <model> <path-to-photo.jpg>
// Reads the API key from env AI_KEY. Marks the photo against the sample quadratic question.
declare(strict_types=1);
require __DIR__ . '/../vendor/autoload.php';
foreach (['marking', 'ai/ai', 'ai/claude', 'ai/openai', 'ai/gemini', 'ai/deepseek'] as $f) require __DIR__ . "/../app/$f.php";
[$_, $provider, $model, $photo] = $argv + [null, null, null, null];
$key = getenv('AI_KEY');
if (!$provider || !$model || !$photo || !$key) exit("Usage: AI_KEY=... php tools/ai-smoke.php <provider> <model> <photo.jpg>\n");

$scheme = [['step' => 'Split the middle term correctly', 'marks' => 1], ['step' => 'Factorise into (2x − 1)(x − 3)', 'marks' => 1], ['step' => 'Both roots x = 1/2 and x = 3', 'marks' => 1]];
$prompt = marking_prompt('Solve 2x² − 7x + 3 = 0 by factorisation.', '(2x − 1)(x − 3) = 0, x = 1/2 or 3', $scheme);
$text = ai_complete(['provider' => $provider, 'model' => $model, 'key' => $key], $prompt, base64_encode(file_get_contents($photo)), MARKING_SCHEMA);
echo "RAW:\n$text\n\nVALIDATED:\n";
print_r(validate_marking(parse_ai_json($text), $scheme));
