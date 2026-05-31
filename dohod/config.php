<?php
declare(strict_types=1);

return [
  'db' => [
    'host' => '127.0.0.1',
    'name' => 'dohod',
    'user' => 'root',
    'pass' => '',
    'charset' => 'utf8mb4',
  ],
  'app' => [
    'session_name' => 'dohod_sess',
    'upload_dir' => __DIR__ . '/storage/uploads',
    'upload_public_path' => '/storage/uploads',
    'max_upload_mb' => 8,
    'allowed_upload_ext' => ['pdf','jpg','jpeg','png'],
  ],
];