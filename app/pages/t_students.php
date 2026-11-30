<?php
$msg = null;
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    $sid = (int)($_POST['id'] ?? 0);
    $pass = (string)($_POST['password'] ?? '');
    try {
        if ($action === 'add') {
            $name = trim((string)($_POST['name'] ?? ''));
            $username = trim((string)($_POST['username'] ?? ''));
            if ($name === '') throw new InvalidArgumentException('Enter a name.');
            if (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $username)) throw new InvalidArgumentException('Username: 3–30 letters, numbers, dots or dashes.');
            if (strlen($pass) < 6) throw new InvalidArgumentException('Password must be at least 6 characters.');
            try {
                q("INSERT INTO users (name, username, password_hash, role) VALUES (?, ?, ?, 'student')", [$name, $username, password_hash($pass, PASSWORD_DEFAULT)]);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') throw new InvalidArgumentException('That username is already taken.');
                throw $e;
            }
            $msg = "Added $name. Give them the username and password.";
        } elseif ($action === 'reset') {
            if (strlen($pass) < 6) throw new InvalidArgumentException('Password must be at least 6 characters.');
            q("UPDATE users SET password_hash = ? WHERE id = ? AND role = 'student'", [password_hash($pass, PASSWORD_DEFAULT), $sid]);
            $msg = 'Password changed.';
        } elseif ($action === 'toggle') {
            q("UPDATE users SET active = 1 - active WHERE id = ? AND role = 'student'", [$sid]);
            $msg = 'Updated.';
        }
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    }
}
$students = q("SELECT id, name, username, active FROM users WHERE role = 'student' ORDER BY active DESC, name")->fetchAll();

layout_start('Students');
if ($msg) echo '<p class="badge">' . e($msg) . '</p>';
if ($error) echo '<p class="warn">' . e($error) . '</p>';
?>
<form method="post" class="card">
  <?= csrf_field() ?><input type="hidden" name="action" value="add">
  <h2>Add a student</h2>
  <label>Name<input name="name" required></label>
  <label>Username<input name="username" required pattern="[A-Za-z0-9._\-]{3,30}"></label>
  <label>Password (6+ characters)<input name="password" type="text" minlength="6" required></label>
  <button>Add student</button>
</form>
<div class="table-wrap"><table><tr><th>Name</th><th>Username</th><th>New password</th><th></th></tr>
<?php foreach ($students as $s): ?>
  <tr class="<?= $s['active'] ? '' : 'quiet' ?>">
    <td><a href="index.php?page=t_student&id=<?= (int)$s['id'] ?>"><?= e($s['name']) ?></a><?= $s['active'] ? '' : ' <small>(inactive)</small>' ?></td>
    <td><?= e($s['username']) ?></td>
    <td><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
      <input name="password" minlength="6" required placeholder="New password"><button class="secondary">Set</button></form></td>
    <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
      <button class="secondary"><?= $s['active'] ? 'Deactivate' : 'Activate' ?></button></form></td>
  </tr>
<?php endforeach ?>
</table></div>
<?php layout_end();
