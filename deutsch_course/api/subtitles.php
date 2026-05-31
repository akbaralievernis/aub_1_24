<?php
/**
 * ============================================================================
 * DEUTSCHBLITZ — API: Субтитры видеоурока
 * ============================================================================
 *
 * Эндпоинт: GET /api/subtitles.php?video_id=1
 *
 * Что делает:
 *   1. Принимает ID видео
 *   2. Находит DE и RU дорожки субтитров в БД
 *   3. Если реплики уже разобраны (cues_parsed=1) — берёт из subtitle_cues
 *   4. Если нет — читает .vtt файлы с диска, парсит через VttParser,
 *      сохраняет в БД и возвращает результат
 *   5. Объединяет DE + RU реплики в формат, ожидаемый фронтендом
 *   6. Возвращает JSON
 *
 * ФОРМАТ ОТВЕТА (который ожидает videoSubtitlesDB на фронтенде):
 *   {
 *     "success": true,
 *     "data": {
 *       "video": { "id": 1, "title_ru": "...", "slug": "..." },
 *       "subtitles": [
 *         {
 *           "time": 2.5,
 *           "duration": 3.5,
 *           "text_de": "Hallo, wie geht es dir?",
 *           "text_ru": "Привет, как дела?"
 *         },
 *         ...
 *       ]
 *     }
 *   }
 *
 * ============================================================================
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/VttParser.php';

// ─── Только GET-запросы ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError(405, 'Метод не разрешён. Используйте GET.');
}

// ─── Валидация входных параметров ───────────────────────────────────────────
$videoId = isset($_GET['video_id']) ? (int) $_GET['video_id'] : 0;

if ($videoId <= 0) {
    jsonError(400, 'Параметр video_id обязателен и должен быть положительным числом.', [
        'example' => '/api/subtitles.php?video_id=1'
    ]);
}

// ─── Подключение к БД ──────────────────────────────────────────────────────
$pdo = getDB();

// ─── Шаг 1: Проверяем, существует ли видео ─────────────────────────────────
$videoStmt = $pdo->prepare(
    'SELECT id, slug, title_de, title_ru, description_ru, video_url, 
            thumbnail_url, duration_sec, difficulty, category
     FROM db_videos 
     WHERE id = ? AND is_published = 1'
);
$videoStmt->execute([$videoId]);
$video = $videoStmt->fetch();

if (!$video) {
    jsonError(404, 'Видео не найдено или не опубликовано.', [
        'video_id' => $videoId
    ]);
}

// ─── Шаг 2: Ищем дорожки субтитров (DE + RU) ──────────────────────────────
$tracksStmt = $pdo->prepare(
    'SELECT id, language, label, vtt_file_path, is_primary, cues_parsed
     FROM db_subtitle_tracks 
     WHERE video_id = ?
     ORDER BY is_primary DESC'
);
$tracksStmt->execute([$videoId]);
$tracks = $tracksStmt->fetchAll();

if (empty($tracks)) {
    jsonError(404, 'Для этого видео пока нет загруженных субтитров.', [
        'video_id' => $videoId,
        'hint'     => 'Загрузите .vtt файлы через admin/upload-vtt.php'
    ]);
}

// Группируем дорожки по языку
$tracksByLang = [];
foreach ($tracks as $track) {
    $tracksByLang[$track['language']] = $track;
}

// ─── Шаг 3: Получаем или парсим реплики ────────────────────────────────────
$parser = new VttParser();

/**
 * Вспомогательная функция: Получить реплики для одной дорожки.
 * Если реплики уже в БД — читаем оттуда.
 * Если нет — парсим .vtt файл, сохраняем в БД, возвращаем.
 */
function getCuesForTrack(PDO $pdo, VttParser $parser, array $track): array
{
    // Если реплики уже распарсены и сохранены в БД
    if ($track['cues_parsed']) {
        $cuesStmt = $pdo->prepare(
            'SELECT cue_index, start_time, end_time, text_content AS text, text_clean
             FROM db_subtitle_cues 
             WHERE track_id = ?
             ORDER BY cue_index ASC'
        );
        $cuesStmt->execute([$track['id']]);
        $cues = $cuesStmt->fetchAll();

        // Приводим типы (PDO возвращает строки)
        foreach ($cues as &$cue) {
            $cue['cue_index']  = (int) $cue['cue_index'];
            $cue['start_time'] = (float) $cue['start_time'];
            $cue['end_time']   = (float) $cue['end_time'];
        }

        return $cues;
    }

    // Реплики ещё не распарсены — читаем .vtt файл
    $vttPath = PROJECT_ROOT . $track['vtt_file_path'];

    if (!file_exists($vttPath)) {
        // Файл не найден — возвращаем пустой массив
        // (не выбрасываем ошибку, т.к. вторая дорожка может быть)
        error_log("VTT file not found: {$vttPath}");
        return [];
    }

    // Парсим файл
    $cues = $parser->parseFile($vttPath);

    // Сохраняем в БД для ускорения последующих запросов
    if (!empty($cues)) {
        $parser->saveCuesToDB($pdo, (int) $track['id'], $cues);
    }

    return $cues;
}


// Получаем реплики для немецкой дорожки (обязательная)
$cuesDe = [];
if (isset($tracksByLang['de'])) {
    $cuesDe = getCuesForTrack($pdo, $parser, $tracksByLang['de']);
}

// Получаем реплики для русской дорожки (опциональная)
$cuesRu = [];
if (isset($tracksByLang['ru'])) {
    $cuesRu = getCuesForTrack($pdo, $parser, $tracksByLang['ru']);
}

// ─── Шаг 4: Объединяем DE + RU в формат фронтенда ─────────────────────────
$mergedSubtitles = $parser->mergeBilingual($cuesDe, $cuesRu);

// ─── Шаг 5: Увеличиваем счётчик просмотров ────────────────────────────────
$pdo->prepare('UPDATE db_videos SET view_count = view_count + 1 WHERE id = ?')
    ->execute([$videoId]);

// ─── Шаг 6: Отправляем JSON-ответ ─────────────────────────────────────────
jsonSuccess([
    'video' => [
        'id'            => (int) $video['id'],
        'slug'          => $video['slug'],
        'title_de'      => $video['title_de'],
        'title_ru'      => $video['title_ru'],
        'description'   => $video['description_ru'],
        'video_url'     => $video['video_url'],
        'thumbnail_url' => $video['thumbnail_url'],
        'duration_sec'  => (int) $video['duration_sec'],
        'difficulty'    => $video['difficulty'],
        'category'      => $video['category'],
    ],
    'subtitles' => $mergedSubtitles,
    'tracks'    => array_map(function($t) {
        return [
            'id'       => (int) $t['id'],
            'language' => $t['language'],
            'label'    => $t['label'],
        ];
    }, $tracks),
], 'Субтитры успешно загружены');
