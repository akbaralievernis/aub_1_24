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
  SELECT t.happened_on, t.type, IFNULL(c.name,'') AS category, t.amount, t.budget_mode, IFNULL(t.note,'') AS note
  FROM transactions t
  LEFT JOIN categories c ON c.id=t.category_id
  WHERE t.user_id=? AND t.happened_on BETWEEN ? AND ?
  ORDER BY t.happened_on ASC, t.id ASC
");
$st->execute([(int)$u['id'],$from,$to]);
$rows = $st->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="transactions_'.$ym.'.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['date','type','category','amount','budget_mode','note']);
foreach ($rows as $r) {
  fputcsv($out, [$r['happened_on'],$r['type'],$r['category'],$r['amount'],$r['budget_mode'],$r['note']]);
}
fclose($out);
exit;