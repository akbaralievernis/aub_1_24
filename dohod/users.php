<?php
declare(strict_types=1);
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/helpers.php';

$u = require_login();
require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD']==='POST') {
  csrf_check();
  $action = (string)($_POST['action'] ?? '');

  if ($action==='add') {
    $email = trim((string)($_POST['email'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');
    $role  = (string)($_POST['role'] ?? 'user');
    if ($email !== '' && $pass !== '' && in_array($role,['admin','user'],true)) {
      $hash = password_hash($pass, PASSWORD_DEFAULT);
      $pdo->prepare("INSERT INTO users(email, pass_hash, role) VALUES(?,?,?)")->execute([$email,$hash,$role]);
    }
  }

  if ($action==='reset') {
    $id = (int)($_POST['id'] ?? 0);
    $pass  = (string)($_POST['password'] ?? '');
    if ($id>0 && $pass!=='') {
      $hash = password_hash($pass, PASSWORD_DEFAULT);
      $pdo->prepare("UPDATE users SET pass_hash=? WHERE id=?")->execute([$hash,$id]);
    }
  }

  if ($action==='delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id>0) $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
  }

  header('Location: users.php'); exit;
}

$rows = $pdo->query("SELECT id,email,role,created_at FROM users ORDER BY id DESC")->fetchAll();
?>
<!doctype html><html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="assets/style.css"><title>Пользователи</title></head>
<body>
<div class="container">
  <div class="nav">
    <div><a href="index.php">← Главная</a></div>
    <div class="links"><a class="danger" href="logout.php">Выход</a></div>
  </div>

  <div class="card">
    <h1>Пользователи</h1>

    <h3>Добавить</h3>
    <form method="post" class="row">
      <input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
      <input type="hidden" name="action" value="add">
      <div class="col"><label>Email</label><input name="email" required></div>
      <div class="col"><label>Пароль</label><input name="password" required></div>
      <div class="col"><label>Роль</label>
        <select name="role"><option value="user">user</option><option value="admin">admin</option></select>
      </div>
      <div class="col" style="display:flex;align-items:end"><button>Создать</button></div>
    </form>

    <h3 style="margin-top:18px">Список</h3>
    <div class="tablewrap">
      <table>
        <thead><tr><th>ID</th><th>Email</th><th>Role</th><th>Created</th><th>Reset pass</th><th>Delete</th></tr></thead>
        <tbody>
        <?php foreach($rows as $r): ?>
          <tr>
            <td><?=h($r['id'])?></td>
            <td><?=h($r['email'])?></td>
            <td><?=h($r['role'])?></td>
            <td><?=h($r['created_at'])?></td>
            <td>
              <form method="post" class="row" style="gap:8px;flex-wrap:nowrap">
                <input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
                <input type="hidden" name="action" value="reset">
                <input type="hidden" name="id" value="<?=h($r['id'])?>">
                <input name="password" placeholder="new pass" required>
                <button>OK</button>
              </form>
            </td>
            <td>
              <form method="post" onsubmit="return confirm('Удалить пользователя?')">
                <input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?=h($r['id'])?>">
                <button class="btn danger">Удалить</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>
</body></html>