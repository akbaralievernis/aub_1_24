<?php
declare(strict_types=1);

/**
 * Конфигурация OkuSpace.
 *
 * ВАЖНО:
 *  - Не коммитьте реальные секреты в Git. Используйте либо переменные окружения,
 *    либо локальный файл `config.local.php` (см. ниже).
 *  - OpenAI-ключ храните в БД (`portal_settings.openai_api_key`) — администратор
 *    может задать его через /admin без редактирования файлов.
 */

// ── Helpers ────────────────────────────────────────────────────────────────
$env = static function (string $key, mixed $default = null): mixed {
    $val = getenv($key);
    if ($val === false || $val === '') {
        return $default;
    }
    return $val;
};

// Авто-детект режима: localhost / 127.0.0.1 / *.test → debug ON, иначе OFF.
$host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? '');
$isLocal = (
    str_contains($host, 'localhost')
    || str_starts_with($host, '127.')
    || str_ends_with($host, '.test')
    || str_ends_with($host, '.local')
);

$config = [
    // App
    'app_name'    => 'OkuSpace',
    'app_version' => '2.0.0',
    'base_url'    => '/',
    'debug'       => (bool) $env('APP_DEBUG', $isLocal ? '1' : ''),

    // Database — задавайте через env-переменные или config.local.php
    // (значения ниже — placeholder'ы только чтобы код не падал в dev-режиме)
    'db_host'    => (string) $env('DB_HOST',    'localhost'),
    'db_name'    => (string) $env('DB_NAME',    'okuspace'),
    'db_user'    => (string) $env('DB_USER',    'root'),
    'db_pass'    => (string) $env('DB_PASS',    ''),
    'db_charset' => 'utf8mb4',
    'db_port'    => (int) $env('DB_PORT', '3306'),

    // Session
    'session_name'     => 'OKUSPACE_SID',
    'session_lifetime' => 60 * 60 * 12,  // 12 hours
    'session_secure'   => (
        (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    ),

    // Upload limits
    'max_image_size'   => 5 * 1024 * 1024,   // 5 MB
    'max_file_size'    => 50 * 1024 * 1024,  // 50 MB
    'upload_dir'       => __DIR__ . '/uploads',
    'allowed_images'   => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],

    // Security
    'bcrypt_cost'      => 12,
    'login_max_attempts' => 5,
    'login_lockout_min'  => 15,

    // Features
    'leaderboard_enabled' => true,
    'gallery_enabled'     => true,

    // ИИ-ключ. Приоритет: env OPENAI_API_KEY → portal_settings.openai_api_key (в БД) → пусто.
    // ВНИМАНИЕ: реальный ключ из репозитория удалён. Если ранее коммитился — ОТЗОВИТЕ его
    // в https://platform.openai.com/api-keys и создайте новый.
    'openai_api_key'      => (string) $env('OPENAI_API_KEY', ''),
];

// ── Локальный override (не коммитится в Git) ──────────────────────────────
// Создайте файл config.local.php со структурой:
//   <?php return ['db_pass' => '...', 'openai_api_key' => 'sk-...'];
if (is_file(__DIR__ . '/config.local.php')) {
    /** @var array $override */
    $override = require __DIR__ . '/config.local.php';
    if (is_array($override)) {
        $config = array_merge($config, $override);
    }
}

return $config;
