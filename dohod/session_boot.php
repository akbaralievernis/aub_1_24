<?php
declare(strict_types=1);

$cfg = (require __DIR__ . '/config.php')['app'];

if (session_status() !== PHP_SESSION_ACTIVE) {
  if (!empty($cfg['session_name'])) {
    session_name((string)$cfg['session_name']);
  }

  session_set_cookie_params(
    0,
    '/',
    '',
    isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    true
  );

  session_start();
}