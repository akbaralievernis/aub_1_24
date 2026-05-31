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

$id = (int)($_GET['id'] ?? 0);
$row = null;

if ($id>0) {
  $st = $pdo->prepare("SELECT * FROM transactions WHERE id=? AND user_id=?");
  $st->execute([$id,(int)$u['id']]);
  $row = $st->fetch();
  if (!$row) { http_response_code(404); exit('Not found'); }
}

$cats = $pdo->query("SELECT id,name,type FROM categories ORDER BY type,name")->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD']==='POST') {
  csrf_check();

  $type = (string)($_POST['type'] ?? 'expense');
  $cat  = (int)($_POST['category_id'] ?? 0);
  $amount = (float)($_POST['amount'] ?? 0);
  $date = (string)($_POST['happened_on'] ?? date('Y-m-d'));
  $note = trim((string)($_POST['note'] ?? ''));
  $mode = (string)($_POST['budget_mode'] ?? 'fact');

  if (!in_array($type, ['income','expense'], true)) $type='expense';
  if (!in_array($mode, ['fact','plan'], true)) $mode='fact';
  if ($amount<=0) $error='Сумма должна быть > 0';

  $receipt = null;
  try {
    $receipt = save_receipt_file($_FILES['receipt'] ?? []);
  } catch (Exception $e) {
    $error = $e->getMessage();
  }

  if ($error==='') {
    if ($id>0) {
      // если загрузили новый файл — удалить старый
      if ($receipt) {
        delete_receipt_file($row['receipt_file']);
      } else {
        $receipt = $row['receipt_file'];
      }

      $up = $pdo->prepare("UPDATE transactions SET type=?, category_id=?, amount=?, happened_on=?, note=?, budget_mode=?, receipt_file=? WHERE id=? AND user_id=?");
      $up->execute([$type, $cat?:null, $amount, $date, $note?:null, $mode, $receipt, $id, (int)$u['id']]);
    } else {
      $ins = $pdo->prepare("INSERT INTO transactions(user_id,type,category_id,amount,happened_on,note,budget_mode,receipt_file) VALUES(?,?,?,?,?,?,?,?)");
      $ins->execute([(int)$u['id'],$type,$cat?:null,$amount,$date,$note?:null,$mode,$receipt]);
    }
    header('Location: transactions.php?ym='.urlencode($ym));
    exit;
  }
}

function v($row, $k, $def='') {
  return $row ? (string)($row[$k] ?? $def) : (string)$def;
}
?>
<!doctype html><html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="assets/style.css"><title>Операция</title></head>
<body>
<div class="container">
  <div class="nav">
    <div><a href="transactions.php?ym=<?=h($ym)?>">← Назад</a></div>
    <div class="links"><a class="danger" href="logout.php">Выход</a></div>
  </div>

  <div class="card">
    <h1><?= $id>0 ? 'Редактировать' : 'Добавить' ?> операцию</h1>
    <?php if ($error): ?><div class="notice red"><?=h($error)?></div><?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="row">
      <input type="hidden" name="csrf" value="<?=h(csrf_token())?>">

      <div class="col">
        <label>Тип</label>
        <select name="type">
          <option value="expense" <?= v($row,'type','expense')==='expense'?'selected':'' ?>>expense</option>
          <option value="income" <?= v($row,'type','expense')==='income'?'selected':'' ?>>income</option>
        </select>
      </div>

      <div class="col">
        <label>Категория</label>
        <select name="category_id">
          <option value="0">—</option>
          <?php foreach ($cats as $c): ?>
            <option value="<?=h($c['id'])?>" <?= (int)v($row,'category_id',0)===(int)$c['id']?'selected':'' ?>>
              <?=h($c['type'])?> · <?=h($c['name'])?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col">
        <label>Сумма</label>
        <input name="amount" value="<?=h(v($row,'amount',''))?>" required>
      </div>

      <div class="col">
        <label>Дата</label>
        <input type="date" name="happened_on" value="<?=h(v($row,'happened_on',date('Y-m-d')))?>" required>
      </div>

      <div class="col">
        <label>Режим</label>
        <select name="budget_mode">
          <option value="fact" <?= v($row,'budget_mode','fact')==='fact'?'selected':'' ?>>fact</option>
          <option value="plan" <?= v($row,'budget_mode','fact')==='plan'?'selected':'' ?>>plan</option>
        </select>
      </div>

      <div class="col">
        <label>Заметка</label>
        <input name="note" value="<?=h(v($row,'note',''))?>">
      </div>

      <div class="col">
        <label>Чек (pdf/jpg/png)</label>
        <input type="file" name="receipt">
      </div>

      <div class="col" style="display:flex;align-items:end">
        <button type="submit">Сохранить</button>
      </div>
    </form>
  </div>
</div>
</body></html>