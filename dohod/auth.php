<?php
declare(strict_types=1);

require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/db.php';

function require_login() {
  $uid = (int)($_SESSION['uid'] ?? 0);
  if ($uid <= 0) {
    header('Location: login.php');
    exit;
  }

  $st = db()->prepare("SELECT id,email,role FROM users WHERE id=? LIMIT 1");
  $st->execute([$uid]);
  $u = $st->fetch();

  if (!$u) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
  }

  $_SESSION['uid'] = (int)$u['id'];
  $_SESSION['email'] = (string)$u['email'];
  $_SESSION['role'] = (string)$u['role'];

  return $u;
}

function require_admin() {
  if ((string)($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Forbidden');
  }
}