<?php
declare(strict_types=1);
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';

$u = require_login();
?>
<!doctype html><html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="assets/style.css"><title>Главная</title></head>
<body>
<div class="container">
  <div class="nav">
    <div><b>DOHOD</b> · <?=h($u['email'])?> (<?=h($u['role'])?>)</div>
    <div class="links">
      <a href="transactions.php">Операции</a>
      <a href="report.php">Отчёт</a>
      <a href="categories.php">Категории</a>
      <a href="budgets.php">Бюджет</a>
      <?php if ((string)$u['role']==='admin'): ?><a href="users.php">Пользователи</a><?php endif; ?>
      <a class="danger" href="logout.php">Выход</a>
    </div>
  </div>

  <div class="card">
    <h1>Панель</h1>
    <p class="muted">Используй меню сверху: операции, категории, бюджеты и отчёты.</p>
  </div>
</div>
</body></html>