<?php
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (attempt_login(trim((string)($_POST['username'] ?? '')), (string)($_POST['password'] ?? ''))) redirect('home');
    $error = 'Wrong username or password.';
}
layout_start('Log in');
?>
<form method="post" class="card narrow">
  <?= csrf_field() ?>
  <?php if ($error): ?><p class="warn"><?= e($error) ?></p><?php endif ?>
  <label>Username<input name="username" autocomplete="username" required autofocus></label>
  <label>Password<input name="password" type="password" autocomplete="current-password" required></label>
  <button>Log in</button>
</form>
<?php layout_end();
