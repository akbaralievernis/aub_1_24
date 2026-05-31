<?php
/**
 * ============================================================================
 * DEUTSCHBLITZ — API: Словарь (Перевод слов + Личный словарь)
 * ============================================================================
 *
 * Эндпоинт: GET  /api/dictionary.php?word=hallo         → Перевод слова
 *           GET  /api/dictionary.php?action=user_words&user_id=1 → Личный словарь
 *           POST /api/dictionary.php                     → Сохранить слово
 *           DELETE /api/dictionary.php                   → Удалить слово
 *
 * ============================================================================
 */

require_once __DIR__ . '/config.php';

$pdo    = getDB();
$method = $_SERVER['REQUEST_METHOD'];


// ═══════════════════════════════════════════════════════════════════════════
// GET-ЗАПРОСЫ
// ═══════════════════════════════════════════════════════════════════════════
if ($method === 'GET') {

    $action = $_GET['action'] ?? 'translate';

    // ─── Перевод одного слова из глобального словаря ─────────────────
    if ($action === 'translate') {

        $word = isset($_GET['word']) ? trim($_GET['word']) : '';
        if (empty($word)) {
            jsonError(400, 'Параметр word обязателен.', [
                'example' => '/api/dictionary.php?word=hallo'
            ]);
        }

        $wordLower = mb_strtolower($word, 'UTF-8');

        $stmt = $pdo->prepare(
            'SELECT word_original, translation, part_of_speech, 
                    example_de, example_ru, phonetic, difficulty
             FROM db_dictionary_words 
             WHERE word_lower = ?'
        );
        $stmt->execute([$wordLower]);
        $result = $stmt->fetch();

        if ($result) {
            jsonSuccess([
                'found'      => true,
                'word'        => $result['word_original'],
                'translation' => $result['translation'],
                'pos'         => $result['part_of_speech'],
                'example_de'  => $result['example_de'],
                'example_ru'  => $result['example_ru'],
                'phonetic'    => $result['phonetic'],
                'difficulty'  => $result['difficulty'],
            ], 'Слово найдено');
        } else {
            jsonSuccess([
                'found'       => false,
                'word'        => $word,
                'translation' => null,
                'hint'        => 'Слово не найдено в глобальном словаре. Добавьте его через админ-панель.'
            ], 'Слово не найдено в словаре');
        }
    }

    // ─── Множественный перевод (пакетный запрос — для предзагрузки) ──
    elseif ($action === 'translate_batch') {

        $wordsRaw = isset($_GET['words']) ? trim($_GET['words']) : '';
        if (empty($wordsRaw)) {
            jsonError(400, 'Параметр words обязателен (через запятую).', [
                'example' => '/api/dictionary.php?action=translate_batch&words=hallo,wie,geht'
            ]);
        }

        // Разбиваем строку "hallo,wie,geht" на массив
        $wordsArray = array_map('trim', explode(',', $wordsRaw));
        $wordsArray = array_filter($wordsArray); // Убираем пустые
        $wordsArray = array_unique($wordsArray);
        $wordsLower = array_map(function($w) { return mb_strtolower($w, 'UTF-8'); }, $wordsArray);

        if (count($wordsLower) > 100) {
            jsonError(400, 'Максимум 100 слов за один пакетный запрос.');
        }

        // Подготавливаем запрос с IN (...)
        $placeholders = implode(',', array_fill(0, count($wordsLower), '?'));
        $stmt = $pdo->prepare(
            "SELECT word_lower, word_original, translation, part_of_speech, phonetic
             FROM db_dictionary_words 
             WHERE word_lower IN ({$placeholders})"
        );
        $stmt->execute($wordsLower);
        $results = $stmt->fetchAll();

        // Формируем словарь { "hallo": { ... }, "wie": { ... } }
        $dict = [];
        foreach ($results as $row) {
            $dict[$row['word_lower']] = [
                'word'        => $row['word_original'],
                'translation' => $row['translation'],
                'pos'         => $row['part_of_speech'],
                'phonetic'    => $row['phonetic'],
            ];
        }

        jsonSuccess([
            'requested' => count($wordsLower),
            'found'     => count($dict),
            'dict'      => $dict,
        ], 'Пакетный перевод выполнен');
    }

    // ─── Личный словарь пользователя ─────────────────────────────────
    elseif ($action === 'user_words') {

        $userId = getCurrentUserId();
        if ($userId <= 0) {
            jsonError(401, 'Необходимо войти в аккаунт.');
        }

        // Поиск (опционально)
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';

        $sql = 'SELECT usw.id, usw.word_text, usw.translation, usw.part_of_speech,
                       usw.mastery_level, usw.times_reviewed, usw.created_at,
                       v.title_ru AS source_video_title
                FROM db_user_saved_words usw
                LEFT JOIN db_videos v ON v.id = usw.source_video_id
                WHERE usw.user_id = ?';
        $params = [$userId];

        if (!empty($search)) {
            $sql .= ' AND (usw.word_text LIKE ? OR usw.translation LIKE ?)';
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        $sql .= ' ORDER BY usw.created_at DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $words = $stmt->fetchAll();

        jsonSuccess([
            'user_id' => $userId,
            'count'   => count($words),
            'words'   => $words,
        ], 'Личный словарь загружен');
    }

    else {
        jsonError(400, "Неизвестное действие: {$action}");
    }
}


// ═══════════════════════════════════════════════════════════════════════════
// POST: СОХРАНЕНИЕ СЛОВА В ЛИЧНЫЙ СЛОВАРЬ
// ═══════════════════════════════════════════════════════════════════════════
elseif ($method === 'POST') {

    // Читаем JSON из тела запроса
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        jsonError(400, 'Тело запроса должно быть в формате JSON.', [
            'example' => '{ "user_id": 1, "word": "Hallo", "translation": "Привет", "pos": "Междометие" }'
        ]);
    }

    // Валидация сессии
    $userId = getCurrentUserId();
    if ($userId <= 0) {
        jsonError(401, 'Сначала войдите в систему.');
    }

    $wordText    = trim($input['word'] ?? '');
    $translation = trim($input['translation'] ?? '');
    $pos         = trim($input['pos'] ?? '');
    $videoId     = isset($input['video_id']) ? (int) $input['video_id'] : null;

    if (empty($wordText) || empty($translation)) {
        jsonError(400, 'Поля word и translation обязательны.');
    }

    // Проверяем дубликат
    $checkStmt = $pdo->prepare(
        'SELECT id FROM db_user_saved_words WHERE user_id = ? AND word_text = ?'
    );
    $checkStmt->execute([$userId, $wordText]);

    if ($checkStmt->fetch()) {
        jsonError(409, 'Слово уже есть в вашем личном словаре.', [
            'word' => $wordText
        ]);
    }

    // Ищем слово в глобальном словаре (для привязки word_id)
    $dictStmt = $pdo->prepare(
        'SELECT id FROM db_dictionary_words WHERE word_lower = ?'
    );
    $dictStmt->execute([mb_strtolower($wordText, 'UTF-8')]);
    $dictWord = $dictStmt->fetch();
    $wordId   = $dictWord ? (int) $dictWord['id'] : null;

    // Вставляем в личный словарь
    $insertStmt = $pdo->prepare(
        'INSERT INTO db_user_saved_words (user_id, word_id, word_text, translation, part_of_speech, source_video_id)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $insertStmt->execute([$userId, $wordId, $wordText, $translation, $pos, $videoId]);

    $newId = (int) $pdo->lastInsertId();

    // Начисляем XP за сохранение слова (если есть таблица users с xp)
    try {
        $pdo->prepare('UPDATE users SET points = points + 10 WHERE id = ?')
            ->execute([$userId]);
    } catch(Exception $e) {}

    jsonSuccess([
        'id'          => $newId,
        'word'        => $wordText,
        'translation' => $translation,
        'xp_awarded'  => 10,
    ], 'Слово успешно сохранено в ваш словарь! +10 XP');
}


// ═══════════════════════════════════════════════════════════════════════════
// DELETE: УДАЛЕНИЕ СЛОВА ИЗ ЛИЧНОГО СЛОВАРЯ
// ═══════════════════════════════════════════════════════════════════════════
elseif ($method === 'DELETE') {

    $input = json_decode(file_get_contents('php://input'), true);

    $userId = getCurrentUserId();
    $wordId = (int) ($input['word_entry_id'] ?? 0);

    if ($userId <= 0 || $wordId <= 0) {
        jsonError(400, 'Некорректные параметры запроса.');
    }

    $deleteStmt = $pdo->prepare(
        'DELETE FROM db_user_saved_words WHERE id = ? AND user_id = ?'
    );
    $deleteStmt->execute([$wordId, $userId]);

    if ($deleteStmt->rowCount() === 0) {
        jsonError(404, 'Слово не найдено или не принадлежит этому пользователю.');
    }

    jsonSuccess(null, 'Слово удалено из вашего словаря.');
}

else {
    jsonError(405, 'Метод не поддерживается.');
}
