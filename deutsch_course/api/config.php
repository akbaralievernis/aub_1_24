<?php
/**
 * ============================================================================
 * DEUTSCHBLITZ — Улучшенная конфигурация (Интеграция с OkuSpace)
 * ============================================================================
 */

// Автоматическое определение пути к корню (htdocs)
$rootPath = dirname(__DIR__, 2);
$globalConfigPath = $rootPath . '/config.php';
$bootstrapPath = $rootPath . '/bootstrap.php';

// Загружаем глобальный конфиг
$globalConfig = file_exists($globalConfigPath) ? require $globalConfigPath : [];

// Интеграция с сессией OkuSpace
if (file_exists($bootstrapPath)) {
    require_once $bootstrapPath;
}

// ─── 1. ПАРАМЕТРЫ ПОДКЛЮЧЕНИЯ ──────────────────────────────────────────────
$db_settings = [
    'host'    => $globalConfig['db_host'] ?? 'localhost',
    'port'    => $globalConfig['db_port'] ?? 3306,
    'name'    => $globalConfig['db_name'] ?? 'if0_41812976_student_portal',
    'user'    => $globalConfig['db_user'] ?? 'root',
    'pass'    => $globalConfig['db_pass'] ?? '',
    'charset' => $globalConfig['db_charset'] ?? 'utf8mb4',
];

// Если мы на локалке, форсируем локальные настройки
if ($_SERVER['REMOTE_ADDR'] === '127.0.0.1' || $_SERVER['REMOTE_ADDR'] === '::1') {
    $db_settings['host'] = 'localhost';
    $db_settings['user'] = 'root';
    $db_settings['pass'] = '';
    // $db_settings['name'] = 'if0_41812976_student_portal'; // Имя БД на локалке такое же
}

define('DB_HOST',    $db_settings['host']);
define('DB_PORT',    $db_settings['port']);
define('DB_NAME',    $db_settings['name']);
define('DB_USER',    $db_settings['user']);
define('DB_PASS',    $db_settings['pass']);
define('DB_CHARSET', $db_settings['charset']);

// Пути
define('PROJECT_ROOT', dirname(__DIR__));
define('SUBTITLES_DIR', PROJECT_ROOT . '/subtitles');
define('VIDEOS_DIR',    PROJECT_ROOT . '/videos');

// ─── 2. PDO-СОЕДИНЕНИЕ (СИНГЛТОН) ──────────────────────────────────────────

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('Deutschblitz DB Error: ' . $e->getMessage());
            jsonResponse(500, ['success' => false, 'error' => 'Database connection failed']);
            exit;
        }
    }
    return $pdo;
}

// ─── 3. ХЕЛПЕР-ФУНКЦИИ ────────────────────────────────────────────────────

define('DEBUG_MODE', $globalConfig['debug'] ?? true);

function jsonResponse(int $httpCode, mixed $data): void
{
    if (!headers_sent()) {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | (DEBUG_MODE ? JSON_PRETTY_PRINT : 0));
    exit;
}

function jsonSuccess(mixed $data, string $message = 'OK'): void
{
    jsonResponse(200, ['success' => true, 'message' => $message, 'data' => $data]);
}

function jsonError(int $httpCode, string $message, mixed $details = null): void
{
    $response = ['success' => false, 'error' => $message];
    if ($details !== null) $response['details'] = $details;
    jsonResponse($httpCode, $response);
}

// ─── 4. SECURITY & SESSION ──────────────────────────────────────────────────

// Функция для получения ID текущего пользователя из сессии портала
function getCurrentUserId(): int
{
    if (isset($_SESSION['user_id'])) {
        return (int) $_SESSION['user_id'];
    }
    // Если сессии нет, но мы в режиме разработки — возвращаем 1
    return DEBUG_MODE ? 1 : 0;
}

// Проверка прав администратора
function isUserAdmin(): bool
{
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') return true;
    if (isset($_SESSION['full_name']) && stripos($_SESSION['full_name'], 'ЭРНИС') !== false) return true;
    return false;
}

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

set_exception_handler(function ($e) {
    error_log('Uncaught Exception: ' . $e->getMessage());
    jsonError(500, 'Internal Server Error', DEBUG_MODE ? $e->getMessage() : null);
});

set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) return;
    throw new ErrorException($message, 0, $severity, $file, $line);
});
