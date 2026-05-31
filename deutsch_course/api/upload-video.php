<?php
/**
 * ============================================================================
 * DEUTSCHBLITZ — Загрузка видеофайлов на сервер
 * ============================================================================
 *
 * ИСПОЛЬЗОВАНИЕ:
 *   POST /api/upload-video.php
 *   Content-Type: multipart/form-data
 *
 *   Поля формы:
 *     - video_title_de    (string)  Название на немецком
 *     - video_title_ru    (string)  Название на русском
 *     - video_description (string)  Описание на русском
 *     - video_difficulty  (string)  A1, A2, B1, B2, C1, C2
 *     - video_category    (string)  Категория (Кафе, Работа, Путешествие...)
 *     - video_file        (file)    Сам видеофайл (.mp4, .webm, .ogg)
 *     - thumbnail_file    (file)    Обложка-картинка (.jpg, .png, .webp)
 *
 * ============================================================================
 */

require_once __DIR__ . '/config.php';

// ─── Только POST ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError(405, 'Используйте POST для загрузки видео.');
}

$pdo = getDB();

// ─── Валидация текстовых полей ──────────────────────────────────────────────
$titleDe = trim($_POST['video_title_de'] ?? '');
$titleRu = trim($_POST['video_title_ru'] ?? '');
$desc    = trim($_POST['video_description'] ?? '');
$diff    = $_POST['video_difficulty'] ?? 'A1';
$cat     = trim($_POST['video_category'] ?? '');

if (empty($titleDe) || empty($titleRu)) {
    jsonError(400, 'Поля video_title_de и video_title_ru обязательны.');
}
if (!in_array($diff, ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'])) {
    jsonError(400, 'Допустимые уровни: A1, A2, B1, B2, C1, C2.');
}

// ─── Генерация URL-friendly slug ───────────────────────────────────────────
function makeSlug(string $text): string
{
    $text = strtolower($text);
    // Немецкие умлауты → латиница
    $umlauts = ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss'];
    $text = str_replace(array_keys($umlauts), array_values($umlauts), $text);
    // Убираем всё кроме букв, цифр и дефисов
    $text = preg_replace('/[^a-z0-9\-]+/', '-', $text);
    $text = trim($text, '-');
    // Убираем двойные дефисы
    $text = preg_replace('/-{2,}/', '-', $text);
    return $text;
}

$slug = makeSlug($titleDe);

// Проверка уникальности slug (добавляем суффикс при конфликте)
$checkSlug = $pdo->prepare('SELECT id FROM db_videos WHERE slug = ?');
$checkSlug->execute([$slug]);
if ($checkSlug->fetch()) {
    $slug .= '-' . time(); // Уникальный суффикс
}

// ─── Обработка видеофайла ───────────────────────────────────────────────────
$videoUrl = '';
$duration = 0;

if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
    $vf = $_FILES['video_file'];
    $vExt = strtolower(pathinfo($vf['name'], PATHINFO_EXTENSION));
    $allowedExts = ['mp4', 'webm', 'ogg', 'mov'];

    if (!in_array($vExt, $allowedExts)) {
        jsonError(400, 'Недопустимый формат видео. Разрешены: ' . implode(', ', $allowedExts), [
            'received' => $vExt
        ]);
    }

    // Максимальный размер: 200 MB (видео!)
    $maxVideoSize = 200 * 1024 * 1024;
    if ($vf['size'] > $maxVideoSize) {
        jsonError(400, 'Видеофайл слишком большой. Максимум: 200 MB.', [
            'received_mb' => round($vf['size'] / 1024 / 1024, 1)
        ]);
    }

    // Создаём папку /videos, если нет
    if (!is_dir(VIDEOS_DIR)) {
        mkdir(VIDEOS_DIR, 0755, true);
    }

    // Имя файла: slug.расширение
    $videoFileName = $slug . '.' . $vExt;
    $videoDestPath = VIDEOS_DIR . '/' . $videoFileName;
    $videoUrl = '/videos/' . $videoFileName;

    if (!move_uploaded_file($vf['tmp_name'], $videoDestPath)) {
        jsonError(500, 'Не удалось сохранить видеофайл.', [
            'target_path' => $videoDestPath
        ]);
    }

    // ─── Определяем длительность видео (нужен FFmpeg или getID3) ─────
    // ── Вариант A: через FFmpeg (рекомендуется) ─────────────────
    if (function_exists('exec')) {
        $ffprobe = shell_exec("ffprobe -v quiet -print_format json -show_format " . escapeshellarg($videoDestPath) . " 2>&1");
        if ($ffprobe) {
            $ffData = json_decode($ffprobe, true);
            if (isset($ffData['format']['duration'])) {
                $duration = (int) round((float) $ffData['format']['duration']);
            }
        }
    }

    // ── Вариант B: без FFmpeg — примерная оценка ──────────────────
    // Если FFmpeg недоступен, можно передать длительность из формы
    if ($duration <= 0 && isset($_POST['video_duration'])) {
        $duration = (int) $_POST['video_duration'];
    }

} else {
    // Видеофайл не загружен — можно указать внешний URL
    $extUrl = trim($_POST['video_external_url'] ?? '');
    if (!empty($extUrl) && filter_var($extUrl, FILTER_VALIDATE_URL)) {
        $videoUrl = $extUrl;
    } else {
        jsonError(400, 'Загрузите видеофайл или укажите внешний URL.');
    }
}

// ─── Обработка обложки (thumbnail) ──────────────────────────────────────────
$thumbUrl = '';

if (isset($_FILES['thumbnail_file']) && $_FILES['thumbnail_file']['error'] === UPLOAD_ERR_OK) {
    $tf = $_FILES['thumbnail_file'];
    $tInfo = getimagesize($tf['tmp_name']);

    if (!$tInfo) {
        jsonError(400, 'Файл обложки не является валидным изображением.');
    }

    $tExt = strtolower(pathinfo($tf['name'], PATHINFO_EXTENSION));
    $allowedImgExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    if (!in_array($tExt, $allowedImgExts)) {
        jsonError(400, 'Недопустимый формат обложки. Разрешены: ' . implode(', ', $allowedImgExts));
    }

    // Создаём папку /thumbnails, если нет
    $thumbsDir = PROJECT_ROOT . '/thumbnails';
    if (!is_dir($thumbsDir)) {
        mkdir($thumbsDir, 0755, true);
    }

    $thumbFileName = $slug . '.' . ($tExt === 'jpeg' ? 'jpg' : $tExt);
    $thumbDestPath = $thumbsDir . '/' . $thumbFileName;
    $thumbUrl = '/thumbnails/' . $thumbFileName;

    if (!move_uploaded_file($tf['tmp_name'], $thumbDestPath)) {
        // Не критично — продолжаем без обложки
        $thumbUrl = '';
        error_log("Не удалось сохранить обложку: {$thumbDestPath}");
    }
}

// ─── Создание записи в БД ───────────────────────────────────────────────────
$insertStmt = $pdo->prepare(
    'INSERT INTO db_videos (slug, title_de, title_ru, description_ru, video_url, thumbnail_url, 
                          duration_sec, difficulty, category, is_published)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
);

try {
    $insertStmt->execute([
        $slug, $titleDe, $titleRu, $desc,
        $videoUrl, $thumbUrl, $duration, $diff, $cat
    ]);
} catch (PDOException $e) {
    jsonError(500, 'Ошибка при сохранении в базу данных.', [
        'error' => $e->getMessage()
    ]);
}

$newVideoId = (int) $pdo->lastInsertId();

jsonSuccess([
    'video_id'      => $newVideoId,
    'slug'          => $slug,
    'video_url'     => $videoUrl,
    'thumbnail_url' => $thumbUrl,
    'duration_sec'  => $duration,
    'next_steps'    => [
        'upload_de_vtt' => "Загрузите DE субтитры: POST /api/upload-vtt.php с video_id={$newVideoId}&language=de",
        'upload_ru_vtt' => "Загрузите RU субтитры: POST /api/upload-vtt.php с video_id={$newVideoId}&language=ru",
    ]
], "Видео «{$titleRu}» успешно добавлено! ID: {$newVideoId}");
