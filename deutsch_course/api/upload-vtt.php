<?php
/**
 * ============================================================================
 * DEUTSCHBLITZ — Загрузка и импорт VTT-файлов субтитров
 * ============================================================================
 *
 * Этот скрипт принимает загруженный .vtt файл, валидирует его,
 * сохраняет на диск, создаёт запись в subtitle_tracks,
 * парсит содержимое и записывает реплики в subtitle_cues.
 *
 * ИСПОЛЬЗОВАНИЕ:
 *   POST /api/upload-vtt.php
 *   Content-Type: multipart/form-data
 *
 *   Поля формы:
 *     - video_id  (int)    ID видео из таблицы videos
 *     - language  (string) Код языка: "de" или "ru"
 *     - label     (string) Название дорожки: "Deutsch" или "Русский"
 *     - vtt_file  (file)   Загружаемый .vtt файл
 *
 * Также можно использовать для пакетного парсинга VTT-файлов,
 * которые уже лежат на сервере в папке /subtitles/.
 * 
 * ============================================================================
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/VttParser.php';

// ─── Только POST-запросы ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError(405, 'Используйте POST для загрузки файлов.');
}

$pdo = getDB();

// ─── Определяем режим работы ────────────────────────────────────────────────
$mode = $_POST['mode'] ?? 'upload'; // "upload" — загрузка файла, "reparse" — перепарсинг существующего


// ═══════════════════════════════════════════════════════════════════════════
// РЕЖИМ 1: Загрузка нового VTT-файла
// ═══════════════════════════════════════════════════════════════════════════
if ($mode === 'upload') {

    // ─── Валидация входных данных ───────────────────────────────────
    $videoId  = isset($_POST['video_id'])  ? (int) $_POST['video_id'] : 0;
    $language = isset($_POST['language'])  ? trim($_POST['language']) : '';
    $label    = isset($_POST['label'])     ? trim($_POST['label']) : '';

    if ($videoId <= 0) {
        jsonError(400, 'Поле video_id обязательно.');
    }
    if (!in_array($language, ['de', 'ru', 'en'])) {
        jsonError(400, 'Поле language должно быть: de, ru или en.');
    }
    if (empty($label)) {
        $label = $language === 'de' ? 'Deutsch' : ($language === 'ru' ? 'Русский' : 'English');
    }

    // ─── Проверяем, существует ли видео ─────────────────────────────
    $videoStmt = $pdo->prepare('SELECT id, slug FROM db_videos WHERE id = ?');
    $videoStmt->execute([$videoId]);
    $video = $videoStmt->fetch();

    if (!$video) {
        jsonError(404, 'Видео с таким ID не найдено.');
    }

    // ─── Валидация загруженного файла ───────────────────────────────
    if (!isset($_FILES['vtt_file']) || $_FILES['vtt_file']['error'] !== UPLOAD_ERR_OK) {
        $errorCode = $_FILES['vtt_file']['error'] ?? -1;
        jsonError(400, 'Ошибка загрузки файла.', [
            'upload_error_code' => $errorCode,
            'hint' => 'Убедитесь, что поле называется vtt_file и файл не пустой.'
        ]);
    }

    $uploadedFile = $_FILES['vtt_file'];

    // Проверка расширения
    $extension = strtolower(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION));
    if ($extension !== 'vtt') {
        jsonError(400, 'Допускаются только файлы с расширением .vtt', [
            'received' => $extension
        ]);
    }

    // Проверка размера (максимум 5 MB)
    $maxSize = 5 * 1024 * 1024;
    if ($uploadedFile['size'] > $maxSize) {
        jsonError(400, 'Файл слишком большой. Максимум: 5 MB.', [
            'received_bytes' => $uploadedFile['size']
        ]);
    }

    // Проверка содержимого (должен начинаться с WEBVTT)
    $firstLine = trim(fgets(fopen($uploadedFile['tmp_name'], 'r')));
    // Удаляем BOM перед проверкой
    $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
    if (!str_starts_with($firstLine, 'WEBVTT')) {
        jsonError(400, 'Файл не является валидным WebVTT (не начинается с WEBVTT).', [
            'first_line' => $firstLine
        ]);
    }

    // ─── Сохранение файла на диск ──────────────────────────────────
    // Создаём папку для субтитров, если нет
    if (!is_dir(SUBTITLES_DIR)) {
        mkdir(SUBTITLES_DIR, 0755, true);
    }

    // Формируем имя файла: {slug}_{lang}.vtt
    $fileName = $video['slug'] . '_' . $language . '.vtt';
    $filePath = SUBTITLES_DIR . '/' . $fileName;
    $dbPath   = '/subtitles/' . $fileName; // Путь для БД (относительный)

    if (!move_uploaded_file($uploadedFile['tmp_name'], $filePath)) {
        jsonError(500, 'Не удалось сохранить файл на сервере.', [
            'target_path' => $filePath
        ]);
    }

    // ─── Создание / обновление записи в subtitle_tracks ────────────
    // Проверяем, есть ли уже дорожка для этого видео + языка
    $existingStmt = $pdo->prepare(
        'SELECT id FROM db_subtitle_tracks WHERE video_id = ? AND language = ?'
    );
    $existingStmt->execute([$videoId, $language]);
    $existing = $existingStmt->fetch();

    if ($existing) {
        // Обновляем существующую
        $trackId = (int) $existing['id'];
        $updateStmt = $pdo->prepare(
            'UPDATE db_subtitle_tracks 
             SET vtt_file_path = ?, label = ?, cues_parsed = 0
             WHERE id = ?'
        );
        $updateStmt->execute([$dbPath, $label, $trackId]);
    } else {
        // Создаём новую
        $isPrimary = ($language === 'de') ? 1 : 0;
        $insertStmt = $pdo->prepare(
            'INSERT INTO db_subtitle_tracks (video_id, language, label, vtt_file_path, is_primary)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insertStmt->execute([$videoId, $language, $label, $dbPath, $isPrimary]);
        $trackId = (int) $pdo->lastInsertId();
    }

    // ─── Парсинг VTT и сохранение реплик ───────────────────────────
    $parser = new VttParser();

    try {
        $cues = $parser->parseFile($filePath);
        $savedCount = $parser->saveCuesToDB($pdo, $trackId, $cues);
    } catch (InvalidArgumentException $e) {
        jsonError(422, 'Ошибка парсинга VTT-файла.', [
            'parser_error' => $e->getMessage()
        ]);
    }

    jsonSuccess([
        'track_id'   => $trackId,
        'video_id'   => $videoId,
        'language'   => $language,
        'file_saved' => $dbPath,
        'cues_count' => $savedCount,
        'cues_preview' => array_slice($cues, 0, 3), // Показываем первые 3 реплики
    ], "VTT-файл успешно загружен и разобран! Реплик: {$savedCount}");
}


// ═══════════════════════════════════════════════════════════════════════════
// РЕЖИМ 2: Перепарсинг существующего VTT-файла
// ═══════════════════════════════════════════════════════════════════════════
elseif ($mode === 'reparse') {

    $trackId = isset($_POST['track_id']) ? (int) $_POST['track_id'] : 0;

    if ($trackId <= 0) {
        jsonError(400, 'Поле track_id обязательно для режима reparse.');
    }

    // Ищем дорожка
    $trackStmt = $pdo->prepare(
        'SELECT id, video_id, language, vtt_file_path FROM db_subtitle_tracks WHERE id = ?'
    );
    $trackStmt->execute([$trackId]);
    $track = $trackStmt->fetch();

    if (!$track) {
        jsonError(404, 'Дорожка субтитров не найдена.');
    }

    $vttPath = PROJECT_ROOT . $track['vtt_file_path'];

    if (!file_exists($vttPath)) {
        jsonError(404, 'VTT-файл не найден на диске.', [
            'expected_path' => $vttPath
        ]);
    }

    $parser = new VttParser();

    try {
        $cues = $parser->parseFile($vttPath);
        $savedCount = $parser->saveCuesToDB($pdo, $trackId, $cues);
    } catch (InvalidArgumentException $e) {
        jsonError(422, 'Ошибка перепарсинга.', [
            'parser_error' => $e->getMessage()
        ]);
    }

    jsonSuccess([
        'track_id'    => $trackId,
        'cues_count'  => $savedCount,
    ], "Перепарсинг завершён. Реплик: {$savedCount}");
}


// ═══════════════════════════════════════════════════════════════════════════
// РЕЖИМ 3: Пакетный парсинг всех не-разобранных дорожек
// ═══════════════════════════════════════════════════════════════════════════
elseif ($mode === 'reparse_all') {

    $tracksStmt = $pdo->query(
        'SELECT id, video_id, language, vtt_file_path 
         FROM db_subtitle_tracks 
         WHERE cues_parsed = 0'
    );
    $tracks = $tracksStmt->fetchAll();

    if (empty($tracks)) {
        jsonSuccess([], 'Все дорожки уже распарсены. Нечего делать.');
    }

    $parser  = new VttParser();
    $results = [];

    foreach ($tracks as $track) {
        $vttPath = PROJECT_ROOT . $track['vtt_file_path'];

        if (!file_exists($vttPath)) {
            $results[] = [
                'track_id' => $track['id'],
                'language' => $track['language'],
                'status'   => 'error',
                'message'  => 'Файл не найден: ' . $vttPath,
            ];
            continue;
        }

        try {
            $cues = $parser->parseFile($vttPath);
            $count = $parser->saveCuesToDB($pdo, (int) $track['id'], $cues);

            $results[] = [
                'track_id'   => $track['id'],
                'language'   => $track['language'],
                'status'     => 'success',
                'cues_count' => $count,
            ];
        } catch (InvalidArgumentException $e) {
            $results[] = [
                'track_id' => $track['id'],
                'language' => $track['language'],
                'status'   => 'error',
                'message'  => $e->getMessage(),
            ];
        }
    }

    jsonSuccess($results, 'Пакетный парсинг завершён.');
}

else {
    jsonError(400, "Неизвестный режим: {$mode}. Допустимые: upload, reparse, reparse_all.");
}
