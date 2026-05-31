<?php
declare(strict_types=1);
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';

$u = require_login();
$pdo = db();

$ym = $_GET['ym'] ?? date('Y-m');
if (!is_valid_ym($ym)) $ym = date('Y-m');
list($from,$to) = month_start_end($ym);

$st = $pdo->prepare("
  SELECT
    SUM(CASE WHEN type='income' AND budget_mode='fact' THEN amount ELSE 0 END) AS income_fact,
    SUM(CASE WHEN type='expense' AND budget_mode='fact' THEN amount ELSE 0 END) AS expense_fact,
    SUM(CASE WHEN type='income' AND budget_mode='plan' THEN amount ELSE 0 END) AS income_plan,
    SUM(CASE WHEN type='expense' AND budget_mode='plan' THEN amount ELSE 0 END) AS expense_plan
  FROM transactions
  WHERE user_id=? AND happened_on BETWEEN ? AND ?
");
$st->execute([(int)$u['id'],$from,$to]);
$s = $st->fetch();

$income_fact = (float)($s['income_fact'] ?? 0);
$expense_fact = (float)($s['expense_fact'] ?? 0);
$balance_fact = $income_fact - $expense_fact;
?>
<!doctype html><html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="assets/style.css"><title>Отчёт</title></head>
<body>
<div class="container">
  <div class="nav">
    <div><a href="index.php">← Главная</a></div>
    <div class="links"><a href="transactions.php?ym=<?=h($ym)?>">Операции</a><a class="danger" href="logout.php">Выход</a></div>
  </div>

  <div class="card">
    <h1>Отчёт за <?=h($ym)?></h1>
    <form method="get" class="row">
      <div class="col"><label>Месяц</label><input name="ym" value="<?=h($ym)?>"></div>
      <div class="col" style="display:flex;align-items:end"><button>Показать</button></div>
    </form>

    <div class="stats">
      <div class="stat"><div class="k">Income fact</div><div class="v"><?=h(number_format($income_fact,2,'.',' '))?></div></div>
      <div class="stat"><div class="k">Expense fact</div><div class="v"><?=h(number_format($expense_fact,2,'.',' '))?></div></div>
      <div class="stat"><div class="k">Balance</div><div class="v"><?=h(number_format($balance_fact,2,'.',' '))?></div></div>
    </div>
  </div>
</div>
</body></html>