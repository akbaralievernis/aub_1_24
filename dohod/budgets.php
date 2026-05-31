<?php
declare(strict_types=1);
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/helpers.php';

$u = require_login();
$pdo = db();

$ym = $_GET['ym'] ?? date('Y-m');
if (!is_valid_ym($ym)) $ym = date('Y-m');

if ($_SERVER['REQUEST_METHOD']==='POST') {
  csrf_check();
  $cat = (int)($_POST['category_id'] ?? 0);
  $amt = (float)($_POST['planned_amount'] ?? 0);

  if ($cat>0) {
    $st = $pdo->prepare("INSERT INTO budgets(user_id, ym, category_id, planned_amount)
                         VALUES(?,?,?,?)
                         ON DUPLICATE KEY UPDATE planned_amount=VALUES(planned_amount)");
    $st->execute([(int)$u['id'],$ym,$cat,$amt]);
  }
  header('Location: budgets.php?ym='.urlencode($ym)); exit;
}

$cats = $pdo->query("SELECT id,name,type FROM categories WHERE type='expense' ORDER BY name")->fetchAll();

$st = $pdo->prepare("
  SELECT b.*, c.name
  FROM budgets b
  JOIN categories c ON c.id=b.category_id
  WHERE b.user_id=? AND b.ym=?
  ORDER BY c.name
");
$st->execute([(int)$u['id'],$ym]);
$rows = $st->fetchAll();
?>
<!doctype html><html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="assets/style.css"><title>Бюджеты</title></head>
<body>
<div class="container">
  <div class="nav">
    <div><a href="index.php">← Главная</a></div>
    <div class="links"><a class="danger" href="logout.php">Выход</a></div>
  </div>

  <div class="card">
    <h1>Бюджет по категориям</h1>

    <form method="get" class="row">
      <div class="col"><label>Месяц</label><input name="ym" value="<?=h($ym)?>"></div>
      <div class="col" style="display:flex;align-items:end"><button>Открыть</button></div>
    </form>

    <form method="post" class="row">
      <input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
      <div class="col">
        <label>Категория (expense)</label>
        <select name="category_id">
          <?php foreach($cats as $c): ?>
            <option value="<?=h($c['id'])?>"><?=h($c['name'])?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col"><label>План</label><input name="planned_amount" required></div>
      <div class="col" style="display:flex;align-items:end"><button>Сохранить</button></div>
    </form>

    <div class="tablewrap">
      <table>
        <thead><tr><th>Категория</th><th>План</th></tr></thead>
        <tbody>
          <?php foreach($rows as $r): ?>
            <tr><td><?=h($r['name'])?></td><td><?=h($r['planned_amount'])?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>
</body></html>