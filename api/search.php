<?php
declare(strict_types=1);

/**
 * GET /api/search.php?q=...
 * JSON-эндпоинт для глобального поиска.
 *  - students:    LOWER(full_name) LIKE
 *  - projects:    title LIKE   (только публичные)
 *  - assignments: title LIKE   (только активные)
 */

require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'unauthorized']);
    exit;
}

$q = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($q) < 2) {
    echo json_encode(['q' => $q, 'results' => []]);
    exit;
}

$like = '%' . $q . '%';
$results = [];

try {
    // Студенты
    $students = db_all(
        "SELECT u.id, u.full_name, sp.avatar_path
         FROM users u
         LEFT JOIN student_profiles sp ON sp.user_id = u.id
         WHERE u.role = 'student' AND LOWER(u.full_name) LIKE LOWER(?)
         ORDER BY u.full_name ASC LIMIT 6",
        [$like],
    );
    foreach ($students as $s) {
        $results[] = [
            'type'   => 'student',
            'icon'   => '👤',
            'title'  => $s['full_name'],
            'url'    => '/student.php?id=' . (int) $s['id'],
            'avatar' => $s['avatar_path'] ?? null,
        ];
    }

    // Проекты
    $projects = db_all(
        "SELECT p.id, p.title, u.full_name AS author
         FROM projects p
         JOIN users u ON u.id = p.user_id
         WHERE p.is_public = 1 AND p.status NOT IN ('draft','rejected')
           AND (LOWER(p.title) LIKE LOWER(?) OR LOWER(p.tags) LIKE LOWER(?))
         ORDER BY p.created_at DESC LIMIT 6",
        [$like, $like],
    );
    foreach ($projects as $p) {
        $results[] = [
            'type'  => 'project',
            'icon'  => '📁',
            'title' => $p['title'],
            'meta'  => 'Автор: ' . $p['author'],
            'url'   => '/project_view.php?id=' . (int) $p['id'],
        ];
    }

    // Задания (только для авторизованных)
    $assignments = db_all(
        "SELECT a.id, a.title, u.full_name AS teacher
         FROM assignments a
         LEFT JOIN users u ON u.id = a.teacher_id
         WHERE a.is_active = 1 AND LOWER(a.title) LIKE LOWER(?)
         ORDER BY a.created_at DESC LIMIT 4",
        [$like],
    );
    foreach ($assignments as $a) {
        $results[] = [
            'type'  => 'assignment',
            'icon'  => '📝',
            'title' => $a['title'],
            'meta'  => 'Преподаватель: ' . ($a['teacher'] ?? '—'),
            'url'   => '/assignments.php',
        ];
    }

} catch (\Throwable $e) {
    error_log('[OkuSpace search] ' . $e->getMessage());
}

echo json_encode([
    'q'       => $q,
    'results' => $results,
], JSON_UNESCAPED_UNICODE);
