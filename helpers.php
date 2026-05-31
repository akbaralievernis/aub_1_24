<?php
declare(strict_types=1);

// ── Output & escaping ──────────────────────────────────────────────────────

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

// ── CSRF ───────────────────────────────────────────────────────────────────

function csrf_token(): string
{
    return (string) ($_SESSION['_csrf'] ?? '');
}

function csrf_validate(?string $token): bool
{
    $sessionToken = $_SESSION['_csrf'] ?? '';
    return $token !== null
        && $token !== ''
        && $sessionToken !== ''
        && hash_equals($sessionToken, $token);
}

// ── Flash messages ─────────────────────────────────────────────────────────

function flash_set(string $type, string $message): void
{
    $_SESSION['_flash'] ??= [];
    $_SESSION['_flash'][$type] = $message;
}

function flash_get(string $type): string
{
    $msg = (string) ($_SESSION['_flash'][$type] ?? '');
    unset($_SESSION['_flash'][$type]);
    return $msg;
}

// ── Portal settings ────────────────────────────────────────────────────────

function get_setting(string $key, string $default = ''): string
{
    static $cache = [];

    if ($cache === []) {
        try {
            $cache = db_all('SELECT setting_key, setting_value FROM portal_settings');
            $cache = array_column($cache, 'setting_value', 'setting_key');
        } catch (\Throwable) {
            $cache = [];
        }
    }

    return (string) ($cache[$key] ?? $default);
}

// ── Time & formatting ──────────────────────────────────────────────────────

function time_ago(string|null $datetime): string
{
    if ($datetime === null || $datetime === '') return '—';

    $diff = time() - strtotime($datetime);

    return match(true) {
        $diff < 60      => 'только что',
        $diff < 3600    => (int) ($diff / 60)    . ' мин. назад',
        $diff < 86400   => (int) ($diff / 3600)  . ' ч. назад',
        $diff < 604800  => (int) ($diff / 86400) . ' дн. назад',
        default         => date('d.m.Y', strtotime($datetime)),
    };
}

function format_bytes(int $bytes): string
{
    return match(true) {
        $bytes >= 1_073_741_824 => round($bytes / 1_073_741_824, 2) . ' ГБ',
        $bytes >= 1_048_576     => round($bytes / 1_048_576, 1)     . ' МБ',
        $bytes >= 1_024         => round($bytes / 1_024)            . ' КБ',
        default                 => $bytes . ' Б',
    };
}

function format_filesize(int $bytes): string
{
    return format_bytes($bytes);
}

// ── Project status badge ───────────────────────────────────────────────────

function project_status_badge(string|null $status): string
{
    return ProjectStatus::fromDb($status)->badge();
}

// ── Notifications ──────────────────────────────────────────────────────────

function notify(
    int $userId,
    string $type,
    string $title,
    string $message,
    string $link = '',
): void {
    try {
        db_query(
            sql: 'INSERT INTO notifications (user_id, type, title, message, link) VALUES (?,?,?,?,?)',
            params: [$userId, $type, $title, $message, $link],
        );
    } catch (\Throwable) { /* silently fail */ }

    // E-mail дублёр — только если пользователь включил уведомления в настройках.
    // Не блокируем основной поток, ошибки идут в error_log.
    try {
        $emailEnabled = (int) (get_setting('mail_notifications', '0'));
        if ($emailEnabled === 1) {
            $user = db_first('SELECT email, full_name FROM users WHERE id = ?', [$userId]);
            if ($user && function_exists('send_mail') && !empty($user['email'])) {
                $hello   = e((string) $user['full_name']);
                $tEsc    = e($title);
                $mEsc    = e($message);
                $href    = $link ? (
                    '<p><a href="' . e('/' . ltrim($link, '/')) . '"
                            style="display:inline-block;background:#e50914;color:#fff;padding:10px 20px;border-radius:8px;font-weight:700;text-decoration:none;">
                        Открыть →</a></p>'
                ) : '';
                send_mail(
                    (string) $user['email'],
                    $title,
                    "<p>Привет, <b>{$hello}</b>!</p><p><b>{$tEsc}</b></p><p>{$mEsc}</p>{$href}",
                );
            }
        }
    } catch (\Throwable $e) {
        error_log('[OkuSpace notify-mail] ' . $e->getMessage());
    }
}

/**
 * Записать событие в ленту активности.
 * action:  project_added | project_submitted | project_graded | assignment_submitted | message_sent | user_joined | ...
 * subjectType: 'project' | 'assignment' | 'user' | null
 * subjectId:   id связанной сущности
 * meta:    произвольные данные (название, оценка и т.п.)
 */
function log_activity(
    int $userId,
    string $action,
    ?string $subjectType = null,
    ?int $subjectId = null,
    array $meta = [],
): void {
    if ($userId <= 0) return;
    try {
        db_query(
            'INSERT INTO activity_log (user_id, action, subject_type, subject_id, meta) VALUES (?, ?, ?, ?, ?)',
            [$userId, $action, $subjectType, $subjectId, $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null],
        );
    } catch (\Throwable $e) {
        error_log('[OkuSpace activity] ' . $e->getMessage());
    }
}

/**
 * Человекочитаемое описание события для ленты.
 */
function format_activity(array $row): string
{
    $meta  = $row['meta'] ? (json_decode((string) $row['meta'], true) ?: []) : [];
    $name  = e((string) ($row['full_name'] ?? 'Пользователь'));
    $title = e((string) ($meta['title'] ?? ''));

    return match ($row['action']) {
        'project_added'        => "<b>{$name}</b> добавил(а) новый проект <i>«{$title}»</i>",
        'project_submitted'    => "<b>{$name}</b> отправил(а) на проверку проект <i>«{$title}»</i>",
        'project_graded'       => "Преподаватель оценил проект <i>«{$title}»</i> студента <b>{$name}</b>" . (isset($meta['grade']) ? " · <b>{$meta['grade']}</b>" : ''),
        'assignment_submitted' => "<b>{$name}</b> сдал(а) задание <i>«{$title}»</i>",
        'user_joined'          => "<b>{$name}</b> присоединил(ся/ась) к OkuSpace 🎉",
        'photo_added'          => "<b>{$name}</b> добавил(а) фото в галерею",
        'help_asked'           => "<b>{$name}</b> просит помощи: <i>«{$title}»</i>",
        default                => "<b>{$name}</b> — {$row['action']}",
    };
}

function unread_notifications(): int
{
    if (!isLoggedIn()) return 0;

    try {
        return (int) db_value(
            sql: 'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0',
            params: [currentUserId()],
        );
    } catch (\Throwable) {
        return 0;
    }
}

// ── File uploads ───────────────────────────────────────────────────────────

function upload_image(string $field, string $uploadDir = 'uploads'): ?string
{
    $file = $_FILES[$field] ?? null;
    if (!$file || (int) $file['error'] !== UPLOAD_ERR_OK) return null;

    $size = (int) $file['size'];
    $config = require __DIR__ . '/config.php';

    if ($size <= 0 || $size > $config['max_image_size']) return null;

    $info = @getimagesize((string) $file['tmp_name']);
    if ($info === false) return null;

    $mime   = (string) ($info['mime'] ?? '');
    $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    if (!isset($extMap[$mime])) return null;

    if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

    $name = bin2hex(random_bytes(16)) . '.' . $extMap[$mime];
    $path = rtrim($uploadDir, '/\\') . '/' . $name;

    if (!move_uploaded_file((string) $file['tmp_name'], $path)) return null;

    return $path;
}

/**
 * Расширения, которые НИКОГДА не должны попадать в uploads/.
 * Даже если Apache настроен на «не выполнять» — лучше блокировать на уровне PHP.
 */
const UPLOAD_BLOCKED_EXT = [
    'php','php3','php4','php5','php7','phtml','pht','phar',
    'cgi','pl','py','jsp','asp','aspx','sh','exe','bat','cmd',
    'htaccess','htpasswd','ini','conf',
];

/**
 * Разрешённые расширения по умолчанию (для проектов, чатов, заданий).
 * Конкретные страницы могут расширить или сузить список.
 */
const UPLOAD_ALLOWED_EXT_DEFAULT = [
    // документы
    'pdf','doc','docx','xls','xlsx','ppt','pptx','txt','rtf','odt','ods','odp','csv',
    // архивы
    'zip','rar','7z','tar','gz',
    // изображения
    'jpg','jpeg','png','gif','webp','svg','bmp',
    // аудио/видео
    'mp3','wav','ogg','mp4','webm','mov','avi','mkv',
    // код (как референс)
    'json','xml','md','log',
];

function upload_file(
    string $field,
    string $uploadDir = 'uploads/projects',
    ?array $allowedExt = null,
): ?array {
    $file = $_FILES[$field] ?? null;
    if (!$file || (int) $file['error'] !== UPLOAD_ERR_OK) return null;

    $origName = basename((string) $file['name']);
    $size     = (int) $file['size'];
    $config   = require __DIR__ . '/config.php';

    if ($size <= 0 || $size > $config['max_file_size']) return null;

    // Проверка расширения (whitelist + жёсткий blacklist)
    $ext     = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowed = $allowedExt ?? UPLOAD_ALLOWED_EXT_DEFAULT;
    if ($ext === '' || in_array($ext, UPLOAD_BLOCKED_EXT, true) || !in_array($ext, $allowed, true)) {
        return null;
    }

    // Доп. защита: исключаем «двойные расширения» (file.php.jpg → видит первое .php)
    $nameWithoutExt = pathinfo($origName, PATHINFO_FILENAME);
    foreach (UPLOAD_BLOCKED_EXT as $bad) {
        if (str_contains(strtolower('.' . $nameWithoutExt . '.'), '.' . $bad . '.')) {
            return null;
        }
    }

    if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

    $safe = bin2hex(random_bytes(12)) . '.' . $ext;
    $path = rtrim($uploadDir, '/\\') . '/' . $safe;

    if (!move_uploaded_file((string) $file['tmp_name'], $path)) return null;

    // На случай, если Apache почему-то не подхватил наш uploads/.htaccess —
    // явно снимаем executable бит.
    @chmod($path, 0644);

    return ['path' => $path, 'original' => $origName, 'size' => $size];
}

// ── Security ───────────────────────────────────────────────────────────────

function generate_password(int $length = 16): string
{
    $chars = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%&';
    $password = '';
    $max = strlen($chars) - 1;
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, $max)];
    }
    return $password;
}

function sanitize_filename(string $name): string
{
    $name = preg_replace('/[^\w\-.]/', '_', $name) ?? $name;
    return substr($name, 0, 200);
}

// ── Password strength score (0-4) ─────────────────────────────────────────

function password_strength(string $password): int
{
    $score = 0;
    if (strlen($password) >= 8)                          $score++;
    if (strlen($password) >= 12)                         $score++;
    if (preg_match('/[A-Z]/', $password) && preg_match('/[a-z]/', $password)) $score++;
    if (preg_match('/\d/', $password))                   $score++;
    if (preg_match('/[^A-Za-z0-9]/', $password))         $score++;
    return min(4, $score);
}

// ── UI helpers ─────────────────────────────────────────────────────────────

/** Build a nav link that automatically marks itself active */
function nav_link(string $href, string $label, string $currentPage = ''): string
{
    $isActive = $currentPage !== '' && str_contains($_SERVER['REQUEST_URI'] ?? '', $currentPage);
    $class    = 'nav-link' . ($isActive ? ' active' : '');
    return "<a href=\"{$href}\" class=\"{$class}\">{$label}</a>";
}
