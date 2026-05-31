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
list($from,$to) = month_start_end($ym);

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action'] ?? '')==='delete') {
  csrf_check();
  $id = (int)($_POST['id'] ?? 0);
  $st = $pdo->prepare("SELECT receipt_file FROM transactions WHERE id=? AND user_id=?");
  $st->execute([$id,(int)$u['id']]);
  $row = $st->fetch();
  if ($row) {
    delete_receipt_file($row['receipt_file']);
    $del = $pdo->prepare("DELETE FROM transactions WHERE id=? AND user_id=?");
    $del->execute([$id,(int)$u['id']]);
  }
  header('Location: transactions.php?ym='.urlencode($ym));
  exit;
}

$cats = $pdo->query("SELECT id,name,type FROM categories ORDER BY type,name")->fetchAll();

$st = $pdo->prepare("
  SELECT t.*, c.name AS category_name
  FROM transactions t
  LEFT JOIN categories c ON c.id=t.category_id
  WHERE t.user_id=? AND t.happened_on BETWEEN ? AND ?
  ORDER BY t.happened_on DESC, t.id DESC
");
$st->execute([(int)$u['id'],$from,$to]);
$rows = $st->fetchAll();

?>
<!doctype html><html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="assets/style.css"><title>Операции</title></head>
<body>
<div class="container">
  <div class="nav">
    <div><a href="index.php">← Главная</a></div>
    <div class="links">
      <a href="transaction_edit.php?ym=<?=h($ym)?>">+ Добавить</a>
      <a href="export_csv.php?ym=<?=h($ym)?>">Экспорт CSV</a>
      <a class="danger" href="logout.php">Выход</a>
    </div>
  </div>

  <div class="card">
    <h1>Операции</h1>
    <form method="get" class="row">
      <div class="col">
        <label>Месяц (YYYY-MM)</label>
        <input name="ym" value="<?=h($ym)?>">
      </div>
      <div class="col" style="display:flex;align-items:end">
        <button>Показать</button>
      </div>
    </form>

    <div class="tablewrap">
      <table>
        <thead><tr>
          <th>Дата</th><th>Тип</th><th>Категория</th><th>Сумма</th><th>Режим</th><th>Заметка</th><th>Чек</th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?=h($r['happened_on'])?></td>
            <td><?=h($r['type'])?></td>
            <td><?=h($r['category_name'] ?: '-')?></td>
            <td><?=h($r['amount'])?></td>
            <td><?=h($r['budget_mode'])?></td>
            <td><?=h($r['note'] ?: '')?></td>
            <td>
              <?php $url = receipt_url($r['receipt_file']); ?>
              <?php if ($url): ?><a href="<?=h($url)?>" target="_blank">файл</a><?php else: ?>-<?php endif; ?>
            </td>
            <td style="white-space:nowrap">
              <a href="transaction_edit.php?id=<?=h($r['id'])?>&ym=<?=h($ym)?>">Ред.</a>
              <form method="post" style="display:inline" onsubmit="return confirm('Удалить?')">
                <input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?=h($r['id'])?>">
                <button class="btn danger" type="submit">X</button>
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