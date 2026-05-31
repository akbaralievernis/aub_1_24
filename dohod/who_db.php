<?php
require_once __DIR__ . '/db.php';
$pdo = db();
echo $pdo->query("SELECT DATABASE()")->fetchColumn();