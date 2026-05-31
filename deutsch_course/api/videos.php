<?php
/**
 * ============================================================================
 * DEUTSCHBLITZ — API: Список видеоуроков
 * ============================================================================
 */

require_once __DIR__ . '/config.php';

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET') {
    jsonError(405, 'Method Not Allowed');
}

$difficulty = $_GET['difficulty'] ?? null;
$category = $_GET['category'] ?? null;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;

$sql = "SELECT id, slug, title_de, title_ru, description_ru, video_url, thumbnail_url, 
               duration_sec, difficulty, category, word_count, view_count 
        FROM db_videos 
        WHERE is_published = 1";
$params = [];

if ($difficulty) {
    $sql .= " AND difficulty = ?";
    $params[] = $difficulty;
}

if ($category) {
    $sql .= " AND category = ?";
    $params[] = $category;
}

$sql .= " ORDER BY sort_order ASC, created_at DESC LIMIT ?";
$params[] = $limit;

try {
    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k + 1, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->execute();
    $videos = $stmt->fetchAll();

    jsonSuccess($videos, 'Список видео загружен');
} catch (PDOException $e) {
    jsonError(500, 'Ошибка при загрузке видео', DEBUG_MODE ? $e->getMessage() : null);
}
