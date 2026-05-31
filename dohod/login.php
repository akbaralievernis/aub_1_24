<?php
declare(strict_types=1);

require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/helpers.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();

  $email = trim((string)($_POST['email'] ?? ''));
  $pass  = (string)($_POST['password'] ?? '');

  if ($email === '' || $pass === '') {
    $error = 'Заполните все поля';
  } else {
    $st = db()->prepare("SELECT id,email,role,pass_hash FROM users WHERE email=? LIMIT 1");
    $st->execute([$email]);
    $u = $st->fetch();

    if (!$u || empty($u['pass_hash'])) {
      $error = 'Неверный email или пароль';
    } elseif (!password_verify($pass, (string)$u['pass_hash'])) {
      $error = 'Неверный email или пароль';
    } else {
      session_regenerate_id(true);
      $_SESSION['uid'] = (int)$u['id'];
      $_SESSION['email'] = (string)$u['email'];
      $_SESSION['role'] = (string)$u['role'];
      header('Location: index.php');
      exit;
    }
  }
}
?>
<!doctype html><html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="assets/style.css"><title>Вход</title></head>
<body>
<div class="container">
  <div class="card" style="max-width:560px;margin:60px auto">
    <h1>Вход</h1>
    <p class="muted">Админ: <b>admin@local</b> / <b>Admin123!</b></p>
    <?php if ($error): ?><div class="notice red"><?=h($error)?></div><?php endif; ?>
    <form method="post" class="row">
      <input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
      <div class="col"><label>Email</label><input name="email" required></div>
      <div class="col"><label>Пароль</label><input type="password" name="password" required></div>
      <div class="col" style="display:flex;align-items:end"><button type="submit">Войти</button></div>
    </form>
  </div>
</div>
</body></html>