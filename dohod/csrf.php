<?php
declare(strict_types=1);
require_once __DIR__ . '/session_boot.php';

function csrf_token() {
  if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
  }
  return (string)$_SESSION['csrf'];
}

function csrf_check() {
  $posted = $_POST['csrf'] ?? null;
  $sess   = $_SESSION['csrf'] ?? null;

  $ok = is_string($posted) && is_string($sess) && $posted !== '' && hash_equals($sess, $posted);
  if (!$ok) {
    http_response_code(403);
    exit('CSRF check failed');
  }
}