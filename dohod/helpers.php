<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

function h($s) {
  return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_cfg() { return require __DIR__ . '/config.php'; }

function ensure_upload_dir() {
  $dir = app_cfg()['app']['upload_dir'];
  if (!is_dir($dir)) mkdir($dir, 0775, true);
  return $dir;
}

function file_ext($name) {
  $p = strrpos((string)$name, '.');
  return $p === false ? '' : strtolower(substr((string)$name, $p + 1));
}

function receipt_url($storedName) {
  if (!$storedName) return null;
  $cfg = app_cfg()['app'];
  $base = isset($cfg['upload_public_path']) ? (string)$cfg['upload_public_path'] : '/storage/uploads';
  return rtrim($base, '/') . '/' . rawurlencode((string)$storedName);
}

function save_receipt_file(array $file) {
  if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;

  if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
    throw new RuntimeException('Ошибка загрузки файла (код '.(int)$file['error'].')');
  }

  $cfg = app_cfg()['app'];
  $maxBytes = (int)$cfg['max_upload_mb'] * 1024 * 1024;
  if (($file['size'] ?? 0) > $maxBytes) {
    throw new RuntimeException('Файл слишком большой. Макс: '.(int)$cfg['max_upload_mb'].' MB');
  }

  $ext = file_ext($file['name'] ?? '');
  $allowed = $cfg['allowed_upload_ext'] ?? ['pdf','jpg','jpeg','png'];
  if (!in_array($ext, $allowed, true)) {
    throw new RuntimeException('Неподдерживаемый тип файла. Разрешено: '.implode(', ', $allowed));
  }

  $dir = ensure_upload_dir();
  $safe = date('Ymd_His').'_' . bin2hex(random_bytes(6)) . '.' . $ext;
  $path = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $safe;

  if (!move_uploaded_file((string)$file['tmp_name'], $path)) {
    throw new RuntimeException('Не удалось сохранить файл');
  }

  return $safe;
}

function delete_receipt_file($storedName) {
  if (!$storedName) return;
  $dir = app_cfg()['app']['upload_dir'];
  $path = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $storedName;
  if (is_file($path)) @unlink($path);
}

function is_valid_ym($ym) { return (bool)preg_match('/^\d{4}-\d{2}$/', (string)$ym); }

function month_start_end($ym) {
  if (!is_valid_ym($ym)) $ym = date('Y-m');
  $start = $ym . '-01';
  $dt = new DateTimeImmutable($start);
  $end = $dt->modify('last day of this month')->format('Y-m-d');
  return [$start, $end];
}