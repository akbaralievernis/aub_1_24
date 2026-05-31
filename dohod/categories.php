<?php
declare(strict_types=1);
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/helpers.php';

$u = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD']==='POST') {
  csrf_check();
  $action = (string)($_POST['action'] ?? '');
  if ($action==='add') {
    $name = trim((string)($_POST['name'] ?? ''));
    $type = (string)($_POST['type'] ?? 'expense');
    $limit = trim((string)($_POST['monthly_limit'] ?? ''));
    $ml = $limit==='' ? null : (float)$limit;
    if ($name !== '' && in_array($type,['income','expense'],true)) {
      $st = $pdo->prepare("INSERT INTO categories(name,type,monthly_limit) VALUES(?,?,?)");
      $st->execute([$name,$type,$ml]);
    }
  }
  if ($action==='delete') {
    $id=(int)$_POST['id'];
    $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
  }
  header('Location: categories.php'); exit;
}

$rows = $pdo->query("SELECT * FROM categories ORDER BY type,name")->fetchAll();
?>
<!doctype html><html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="assets/style.css"><title>Категории</title></head>
<body>
<div class="container">
  <div class="nav">
    <div><a href="index.php">← Главная</a></div>
    <div class="links"><a class="danger" href="logout.php">Выход</a></div>
  </div>

  <div class="card">
    <h1>Категории</h1>

    <form method="post" class="row">
      <input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
      <input type="hidden" name="action" value="add">
      <div class="col"><label>Название</label><input name="name" required></div>
      <div class="col"><label>Тип</label>
        <select name="type">
          <option value="expense">expense</option>
          <option value="income">income</option>
        </select>
      </div>
      <div class="col"><label>Лимит/мес (опц.)</label><input name="monthly_limit" placeholder="например 5000"></div>
      <div class="col" style="display:flex;align-items:end"><button>Добавить</button></div>
    </form>

    <div class="tablewrap">
      <table>
        <thead><tr><th>ID</th><th>Тип</th><th>Название</th><th>Лимит</th><th></th></tr></thead>
        <tbody>
        <?php foreach($rows as $r): ?>
          <tr>
            <td><?=h($r['id'])?></td>
            <td><?=h($r['type'])?></td>
            <td><?=h($r['name'])?></td>
            <td><?=h($r['monthly_limit']===null?'-':$r['monthly_limit'])?></td>
            <td>
              <form method="post" onsubmit="return confirm('Удалить категорию?')" style="display:inline">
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