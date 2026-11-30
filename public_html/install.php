<?php
declare(strict_types=1);
$app = __DIR__ . '/../app';
$uploads = __DIR__ . '/../uploads';
if (is_file("$app/config.php")) {
    http_response_code(403);
    exit('Already installed. Log in at index.php.');
}
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

$checks = [
    'PHP 8.1 or newer' => PHP_VERSION_ID >= 80100,
    'PDO MySQL extension' => extension_loaded('pdo_mysql'),
    'cURL extension' => extension_loaded('curl'),
    'mbstring extension' => extension_loaded('mbstring'),
    'Zip extension (for backups)' => class_exists('ZipArchive'),
    'app/ folder is writable' => is_writable($app),
    'uploads/ folder is writable' => is_writable($uploads),
    'vendor/ folder present' => is_file(__DIR__ . '/../vendor/autoload.php'),
];
$ready = !in_array(false, $checks, true);
$hasGd = extension_loaded('gd');

function run_sql(PDO $pdo, string $sql): void
{
    foreach (preg_split('/;\s*$/m', $sql) as $stmt) {
        if (trim($stmt) !== '') $pdo->exec($stmt);
    }
}

$error = null;
$f = fn(string $k, string $d = '') => htmlspecialchars((string)($_POST[$k] ?? $d), ENT_QUOTES, 'UTF-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ready) {
    try {
        if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) throw new RuntimeException('Form expired. Reload the page.');
        $tz = trim($_POST['timezone'] ?? '');
        if (!preg_match('/^[+-]\d{2}:\d{2}$/', $tz)) throw new RuntimeException('Time zone must look like +05:30.');
        $tutorUser = trim($_POST['tutor_username'] ?? '');
        if (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $tutorUser)) throw new RuntimeException('Username: 3–30 letters, numbers, dots, dashes.');
        if (strlen($_POST['tutor_password'] ?? '') < 8) throw new RuntimeException('Tutor password must be at least 8 characters.');
        if (trim($_POST['tutor_name'] ?? '') === '') throw new RuntimeException('Enter your name.');

        $dsn = 'mysql:host=' . trim($_POST['db_host']) . ';dbname=' . trim($_POST['db_name']) . ';charset=utf8mb4';
        $pdo = new PDO($dsn, trim($_POST['db_user']), $_POST['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        try { $n = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='tutor'")->fetchColumn(); } catch (PDOException $e) { $n = 0; }
        if ($n > 0) throw new RuntimeException('This database already has a tutor account. To keep your data, restore app/config.php instead. To start fresh, use a new empty database.');
        $pdo->exec('SET time_zone = ' . $pdo->quote($tz));
        run_sql($pdo, file_get_contents("$app/schema.sql"));
        run_sql($pdo, file_get_contents("$app/seed.sql"));
        $pdo->prepare("INSERT INTO users (name, username, password_hash, role) VALUES (?, ?, ?, 'tutor')")
            ->execute([trim($_POST['tutor_name']), $tutorUser, password_hash($_POST['tutor_password'], PASSWORD_DEFAULT)]);

        $config = [
            'db_dsn' => $dsn, 'db_user' => trim($_POST['db_user']), 'db_pass' => $_POST['db_pass'],
            'timezone' => $tz, 'uploads_dir' => realpath($uploads),
        ];
        if (file_put_contents("$app/config.php", "<?php\nreturn " . var_export($config, true) . ";\n") === false) {
            throw new RuntimeException('Could not write app/config.php. Check folder permissions.');
        }
        header('Location: index.php');
        exit;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Install · Maths 10</title><link rel="stylesheet" href="assets/app.css"></head>
<body><main>
<h1>Install</h1>
<ul class="list">
<?php foreach ($checks as $label => $ok): ?>
  <li><span><?= $label ?></span><small><?= $ok ? 'OK' : 'MISSING' ?></small></li>
<?php endforeach ?>
  <li><span>GD extension (photo resizing, optional)</span><small><?= $hasGd ? 'OK' : 'missing – photos kept as uploaded' ?></small></li>
</ul>
<?php if (!$ready): ?><p class="warn">Fix the missing items above, then reload this page.</p><?php else: ?>
<?php if ($error): ?><p class="warn"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif ?>
<form method="post" class="card">
  <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
  <h2>Database (from cPanel → MySQL Databases)</h2>
  <label>Host<input name="db_host" value="<?= $f('db_host', 'localhost') ?>" required></label>
  <label>Database name<input name="db_name" value="<?= $f('db_name') ?>" required></label>
  <label>Database user<input name="db_user" value="<?= $f('db_user') ?>" required></label>
  <label>Database password<input name="db_pass" type="password"></label>
  <label>Time zone offset (India +05:30, Gulf +03:00/+04:00)<input name="timezone" value="<?= $f('timezone', '+05:30') ?>" required></label>
  <h2>Your tutor login</h2>
  <label>Your name<input name="tutor_name" value="<?= $f('tutor_name') ?>" required></label>
  <label>Username<input name="tutor_username" value="<?= $f('tutor_username') ?>" required></label>
  <label>Password (8+ characters)<input name="tutor_password" type="password" minlength="8" required></label>
  <button>Install</button>
</form>
<?php endif ?>
</main></body></html>
