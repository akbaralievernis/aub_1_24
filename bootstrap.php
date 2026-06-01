<?php
declare(strict_types=1);

$config = require __DIR__ . '/config.php';

// ── Composer autoload (опционально — если установлен) ─────────────────────
if (is_file(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

// ── Load core classes explicitly (работают и без composer) ─────────────────
require_once __DIR__ . '/src/Enum/UserRole.php';
require_once __DIR__ . '/src/Enum/ProjectStatus.php';
require_once __DIR__ . '/src/Http/Request.php';

// ── Session ────────────────────────────────────────────────────────────────
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name($config['session_name']);
    session_set_cookie_params([
        'lifetime' => $config['session_lifetime'],
        'path'     => '/',
        'domain'   => '',
        'secure'   => (bool) $config['session_secure'],
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ── Session expiry ─────────────────────────────────────────────────────────
$now = time();
if (isset($_SESSION['_last_activity'])) {
    if ($now - (int) $_SESSION['_last_activity'] > $config['session_lifetime']) {
        session_unset();
        session_destroy();
        session_start();
    }
}
$_SESSION['_last_activity'] = $now;

// ── Security headers ───────────────────────────────────────────────────────
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// ── Core requires ──────────────────────────────────────────────────────────
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/includes/lang.php';
require_once __DIR__ . '/includes/mailer.php';

if (isset($_SESSION['user_id'])) {
    try {
        db()->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?")->execute([$_SESSION['user_id']]);
    } catch (\Throwable $e) {}
}

// ── Auto-Migration (выполняется ОДИН РАЗ; флаг хранится локально) ─────────
$migrationFlag = __DIR__ . '/data/.schema_v7.flag';
$runMigration  = !is_file($migrationFlag) || isset($_GET['__force_migrate']);
if ($runMigration) {
try {
    $pdo = db();
    if (!is_dir(__DIR__ . '/data')) @mkdir(__DIR__ . '/data', 0755, true);

    // ── БАЗОВЫЕ ТАБЛИЦЫ (раньше ожидались импортированными из schema.sql) ──
    // users
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(120) NOT NULL,
        email VARCHAR(190) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('student','teacher','admin') NOT NULL DEFAULT 'student',
        is_premium TINYINT(1) DEFAULT 0,
        last_seen DATETIME DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // subjects
    $pdo->exec("CREATE TABLE IF NOT EXISTS subjects (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        description TEXT NULL,
        icon VARCHAR(50) NULL,
        teacher_id INT UNSIGNED DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // projects
    $pdo->exec("CREATE TABLE IF NOT EXISTS projects (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        subject_id INT UNSIGNED DEFAULT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT NULL,
        link_url VARCHAR(500) DEFAULT NULL,
        tags VARCHAR(255) DEFAULT NULL,
        file_path VARCHAR(255) DEFAULT NULL,
        file_original_name VARCHAR(255) DEFAULT NULL,
        file_size INT DEFAULT 0,
        is_public TINYINT(1) DEFAULT 1,
        status ENUM('draft','submitted','reviewing','approved','rejected') DEFAULT 'draft',
        grade VARCHAR(50) DEFAULT NULL,
        teacher_comment TEXT NULL,
        views INT UNSIGNED DEFAULT 0,
        submitted_at DATETIME DEFAULT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (user_id),
        INDEX (subject_id),
        INDEX (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // notifications
    $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        type VARCHAR(50) NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NULL,
        link VARCHAR(255) DEFAULT '',
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (user_id, is_read)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // student_likes
    $pdo->exec("CREATE TABLE IF NOT EXISTS student_likes (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        from_user_id INT UNSIGNED NOT NULL,
        to_user_id INT UNSIGNED NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_like (from_user_id, to_user_id),
        INDEX (to_user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Начальные предметы (только если таблица пуста)
    $hasSubjects = (int) $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
    if ($hasSubjects === 0) {
        $pdo->exec("INSERT INTO subjects (name, icon) VALUES
            ('Разработка игр на Javascript', '🎮'),
            ('Правоведение, правовые основы профессиональной деятельности', '⚖️'),
            ('Инженерная и компьютерная графика', '📐'),
            ('Техническая физика', '⚛️'),
            ('Производственная практика', '🛠️'),
            ('Основы научных исследований', '🔬'),
            ('Физическое воспитание', '⚽')");
    }

    // portal_settings
    $pdo->exec("CREATE TABLE IF NOT EXISTS portal_settings (setting_key VARCHAR(100) PRIMARY KEY, setting_value TEXT, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    // assignments
    $pdo->exec("CREATE TABLE IF NOT EXISTS assignments (id INT AUTO_INCREMENT PRIMARY KEY, teacher_id INT NOT NULL, subject_id INT, title VARCHAR(255) NOT NULL, description TEXT NOT NULL, deadline DATETIME, max_grade INT DEFAULT 100, file_path VARCHAR(255), file_original_name VARCHAR(255), is_active TINYINT(1) DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    // submissions
    $pdo->exec("CREATE TABLE IF NOT EXISTS assignment_submissions (id INT AUTO_INCREMENT PRIMARY KEY, assignment_id INT NOT NULL, student_id INT NOT NULL, project_id INT, file_path VARCHAR(255), file_original_name VARCHAR(255), comment TEXT, grade VARCHAR(50), teacher_comment TEXT, status ENUM('submitted', 'late', 'graded', 'returned') DEFAULT 'submitted', submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, graded_at DATETIME, UNIQUE KEY (assignment_id, student_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    
    // subjects (add teacher_id)
    $pdo->exec("CREATE TABLE IF NOT EXISTS subjects (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255) NOT NULL, description TEXT, icon VARCHAR(50), teacher_id INT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    $cols = $pdo->query("SHOW COLUMNS FROM subjects")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('teacher_id', $cols)) $pdo->exec("ALTER TABLE subjects ADD COLUMN teacher_id INT AFTER icon;");

    // student_profiles
    $pdo->exec("CREATE TABLE IF NOT EXISTS student_profiles (user_id INT PRIMARY KEY, bio TEXT, skills TEXT, avatar_path VARCHAR(255), photo_path VARCHAR(255), video_url VARCHAR(255), extra_text TEXT, is_email_public TINYINT(1) DEFAULT 0, points INT DEFAULT 0, last_seen DATETIME) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // users (add is_premium)
    $cols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('is_premium', $cols)) $pdo->exec("ALTER TABLE users ADD COLUMN is_premium TINYINT(1) DEFAULT 0;");

    // help_requests
    $pdo->exec("CREATE TABLE IF NOT EXISTS help_requests (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, title VARCHAR(255) NOT NULL, description TEXT NOT NULL, price VARCHAR(100) DEFAULT 'Договорная', file_path VARCHAR(255), status ENUM('open', 'in_progress', 'closed') DEFAULT 'open', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    // help_responses
    $pdo->exec("CREATE TABLE IF NOT EXISTS help_responses (id INT AUTO_INCREMENT PRIMARY KEY, request_id INT NOT NULL, user_id INT UNSIGNED NOT NULL, message TEXT NOT NULL, file_path VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // proctored testing tables
    $pdo->exec("CREATE TABLE IF NOT EXISTS tests (id INT AUTO_INCREMENT PRIMARY KEY, subject_id INT NOT NULL, teacher_id INT UNSIGNED NOT NULL, title VARCHAR(255) NOT NULL, description TEXT, duration_minutes INT DEFAULT 45, is_proctored TINYINT(1) DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    $pdo->exec("CREATE TABLE IF NOT EXISTS test_questions (id INT AUTO_INCREMENT PRIMARY KEY, test_id INT NOT NULL, question_text TEXT NOT NULL, question_type ENUM('single','multiple','text') DEFAULT 'single', points INT DEFAULT 1) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    $pdo->exec("CREATE TABLE IF NOT EXISTS test_options (id INT AUTO_INCREMENT PRIMARY KEY, question_id INT NOT NULL, option_text TEXT NOT NULL, is_correct TINYINT(1) DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    $pdo->exec("CREATE TABLE IF NOT EXISTS test_attempts (id INT AUTO_INCREMENT PRIMARY KEY, test_id INT NOT NULL, student_id INT UNSIGNED NOT NULL, score INT DEFAULT 0, warnings_count INT DEFAULT 0, status ENUM('in_progress', 'completed', 'failed') DEFAULT 'in_progress', started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, finished_at DATETIME) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // ai_analysis_results
    $pdo->exec("CREATE TABLE IF NOT EXISTS ai_analysis_results (id INT AUTO_INCREMENT PRIMARY KEY, target_type ENUM('submission', 'code') NOT NULL, target_id INT NOT NULL, ai_score INT, ai_comment TEXT, is_ai_generated TINYINT(1) DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // --- NEW TEACHER IMPROVEMENTS ---
    // shared_materials
    $pdo->exec("CREATE TABLE IF NOT EXISTS shared_materials (id INT AUTO_INCREMENT PRIMARY KEY, teacher_id INT NOT NULL, subject_id INT, title VARCHAR(255) NOT NULL, content TEXT, type ENUM('text', 'presentation', 'link') DEFAULT 'text', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    
    // teacher_profiles
    $pdo->exec("CREATE TABLE IF NOT EXISTS teacher_profiles (user_id INT PRIMARY KEY, bio TEXT, avatar_path VARCHAR(255), experience VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Add ai_criteria to assignments
    $cols = $pdo->query("SHOW COLUMNS FROM assignments")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('ai_criteria', $cols)) $pdo->exec("ALTER TABLE assignments ADD COLUMN ai_criteria TEXT AFTER description;");

    // Add proctoring_log to test_attempts
    $cols = $pdo->query("SHOW COLUMNS FROM test_attempts")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('proctoring_log', $cols)) $pdo->exec("ALTER TABLE test_attempts ADD COLUMN proctoring_log TEXT AFTER warnings_count;");

    // Add columns to student_profiles
    $cols = $pdo->query("SHOW COLUMNS FROM student_profiles")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('group_name',  $cols)) $pdo->exec("ALTER TABLE student_profiles ADD COLUMN group_name VARCHAR(100) DEFAULT 'АУБ-1-24' AFTER user_id;");
    if (!in_array('specialty',   $cols)) $pdo->exec("ALTER TABLE student_profiles ADD COLUMN specialty VARCHAR(255) DEFAULT NULL;");
    if (!in_array('phone',       $cols)) $pdo->exec("ALTER TABLE student_profiles ADD COLUMN phone VARCHAR(50) DEFAULT NULL;");
    if (!in_array('birth_date',  $cols)) $pdo->exec("ALTER TABLE student_profiles ADD COLUMN birth_date DATE DEFAULT NULL;");
    if (!in_array('social_links',$cols)) $pdo->exec("ALTER TABLE student_profiles ADD COLUMN social_links TEXT DEFAULT NULL;");

    // Add last_seen to users
    $cols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('last_seen', $cols)) $pdo->exec("ALTER TABLE users ADD COLUMN last_seen DATETIME DEFAULT NULL;");

    // Messages table
    $pdo->exec("CREATE TABLE IF NOT EXISTS messages (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        sender_id INT UNSIGNED NOT NULL,
        receiver_id INT UNSIGNED NOT NULL,
        message TEXT NOT NULL,
        file_path VARCHAR(255) DEFAULT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (sender_id),
        INDEX (receiver_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $cols = $pdo->query("SHOW COLUMNS FROM messages")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('file_path', $cols)) $pdo->exec("ALTER TABLE messages ADD COLUMN file_path VARCHAR(255) DEFAULT NULL AFTER message;");

    // Gallery photos table
    $pdo->exec("CREATE TABLE IF NOT EXISTS gallery_photos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        title VARCHAR(255) NOT NULL,
        category VARCHAR(50) NOT NULL DEFAULT 'events',
        subject VARCHAR(100) DEFAULT NULL,
        file_path VARCHAR(255) NOT NULL,
        taken_date DATE DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (category),
        INDEX (taken_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // ai_usage — для квот на AI-эндпоинты
    $pdo->exec("CREATE TABLE IF NOT EXISTS ai_usage (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        endpoint VARCHAR(64) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_time (user_id, created_at),
        INDEX idx_endpoint  (endpoint)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // activity_log — лента событий
    $pdo->exec("CREATE TABLE IF NOT EXISTS activity_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        action VARCHAR(64) NOT NULL,
        subject_type VARCHAR(32) DEFAULT NULL,
        subject_id INT UNSIGNED DEFAULT NULL,
        meta JSON DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_created (created_at),
        INDEX idx_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // email-верификация + 2FA — колонки users
    $cols = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('verified_at',         $cols, true)) $pdo->exec('ALTER TABLE users ADD COLUMN verified_at DATETIME DEFAULT NULL');
    if (!in_array('verification_token',  $cols, true)) $pdo->exec('ALTER TABLE users ADD COLUMN verification_token VARCHAR(64) DEFAULT NULL');
    if (!in_array('totp_secret',         $cols, true)) $pdo->exec('ALTER TABLE users ADD COLUMN totp_secret VARCHAR(64) DEFAULT NULL');
    if (!in_array('totp_enabled',        $cols, true)) $pdo->exec('ALTER TABLE users ADD COLUMN totp_enabled TINYINT(1) DEFAULT 0');

    // Помечаем, что схема актуальна — больше не гоняем DDL на каждом запросе.
    @file_put_contents($migrationFlag, date('c'));
} catch (\Throwable $e) {
    // Тихо игнорируем — основной флоу не должен падать.
    error_log('[OkuSpace migration] ' . $e->getMessage());
}
} // end if $runMigration

require_once __DIR__ . '/auth.php';

// ── CSRF token ─────────────────────────────────────────────────────────────
if (empty($_SESSION['_csrf'])) {
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
}

// ── Constants ──────────────────────────────────────────────────────────────
define('APP_NAME',    $config['app_name']);
define('APP_VERSION', $config['app_version'] ?? '1.0.0');
define('BASE_URL',    $config['base_url']);
define('DEBUG',       $config['debug']);

/**
 * Кеш-бастер для статики. На проде использует APP_VERSION → кэш браузера работает.
 * На локалке (debug=true) использует filemtime → правки видны сразу.
 */
if (!function_exists('asset_v')) {
    function asset_v(string $relPath): string
    {
        if (DEBUG) {
            $abs = __DIR__ . '/' . ltrim($relPath, '/');
            return is_file($abs) ? (string) filemtime($abs) : APP_VERSION;
        }
        return APP_VERSION;
    }
}

// ── Error / exception handlers (dev-friendly, prod-safe) ──────────────────
set_exception_handler(function (\Throwable $e) use ($config): void {
    if ($config['debug']) {
        echo '<pre style="background:#fef2f2;color:#991b1b;padding:20px;border-radius:8px;font-size:14px;margin:20px;">';
        echo '<strong>' . get_class($e) . ':</strong> ' . htmlspecialchars($e->getMessage()) . "\n\n";
        echo htmlspecialchars($e->getTraceAsString());
        echo '</pre>';
    } else {
        http_response_code(500);
        echo '<div style="font-family:sans-serif;padding:40px;text-align:center;">';
        echo '<h2>⚠️ Что-то пошло не так</h2>';
        echo '<p>Мы уже работаем над этим. Попробуйте обновить страницу.</p>';
        echo '<a href="/">← На главную</a></div>';
    }
    exit;
});
