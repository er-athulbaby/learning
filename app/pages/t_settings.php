<?php
$msg = null;
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'save') {
        $p = (string)($_POST['provider'] ?? '');
        if (!isset(AI_PROVIDERS[$p])) $p = 'claude';
        set_setting('ai_provider', $p);
        foreach (array_keys(AI_PROVIDERS) as $prov) {
            set_setting("model_$prov", trim((string)($_POST["model_$prov"] ?? '')));
            $key = trim((string)($_POST["key_$prov"] ?? ''));
            if ($key !== '') set_setting("key_$prov", $key);
        }
        set_setting('daily_limit', (string)max(1, min(100, (int)($_POST['daily_limit'] ?? 10))));
        $msg = 'Settings saved.';
    } else {
        try {
            session_write_close();
            $text = ai_complete(ai_config(), 'The image should show a line of handwritten maths. Reply with JSON only: {"ok": true} if you can read the maths in the image, otherwise {"ok": false}.', base64_encode((string)file_get_contents(APP . '/sample.jpg')), TEST_SCHEMA);
            if ((parse_ai_json($text)['ok'] ?? false) !== true) throw new RuntimeException('the model could not read the sample photo. Choose a model that accepts images.');
            $cfg = ai_config();
            $msg = 'Connection works: ' . AI_PROVIDERS[$cfg['provider']] . ' / ' . $cfg['model'];
        } catch (Throwable $e) {
            $error = 'Test failed: ' . $e->getMessage();
        }
    }
}
$current = (string)setting('ai_provider', 'claude');
$mask = fn(string $k) => ($v = (string)setting($k, '')) === '' ? 'not set' : 'saved, ends in …' . substr($v, -4);

layout_start('Settings');
if ($msg) echo '<p class="badge">' . e($msg) . '</p>';
if ($error) echo '<p class="warn">' . e($error) . '</p>';
?>
<form method="post" class="card">
  <?= csrf_field() ?><input type="hidden" name="action" value="save">
  <h2>AI marking</h2>
  <label>Provider used for marking<select name="provider">
    <?php foreach (AI_PROVIDERS as $k => $label): ?><option value="<?= $k ?>" <?= $k === $current ? 'selected' : '' ?>><?= $label ?></option><?php endforeach ?>
  </select></label>
  <?php foreach (AI_PROVIDERS as $k => $label): ?>
    <h2><?= $label ?></h2>
    <label>Model<input name="model_<?= $k ?>" value="<?= e(setting("model_$k", '') ?: ($k === 'claude' ? 'claude-opus-5-5' : '')) ?>"
      placeholder="<?= e(['claude' => 'claude-opus-5-5', 'deepseek' => 'deepseek-flash (the DeepSeek model that reads photos)'][$k] ?? 'model name from the provider (must accept images)') ?>"></label>
    <label>API key <small>(<?= e($mask("key_$k")) ?>, leave blank to keep)</small><input name="key_<?= $k ?>" type="password" autocomplete="new-password"></label>
  <?php endforeach ?>
  <h2>Limits</h2>
  <label>Answers per student per day<input name="daily_limit" type="number" min="1" max="100" value="<?= e(setting('daily_limit', '10')) ?>"></label>
  <button>Save settings</button>
</form>
<form method="post" class="card row"><?= csrf_field() ?><input type="hidden" name="action" value="test">
  <span>Check the saved provider, model and key:</span><button class="secondary">Test connection</button></form>
<div class="card"><h2>Backup</h2><p>Downloads all data and photos as one zip. It includes your API keys, so keep it private.</p>
  <a class="button" href="index.php?page=t_backup">Download backup</a></div>
<?php layout_end();
