<?php
/**
 * ============================================================================
 * DEUTSCHBLITZ — VTT Parser (WebVTT → JSON → MySQL)
 * ============================================================================
 *
 * Класс для парсинга файлов субтитров в формате WebVTT (.vtt).
 * 
 * Что делает:
 *   1. Читает .vtt файл с диска
 *   2. Разбивает его на отдельные реплики (cues)
 *   3. Извлекает таймкоды (start_time, end_time) и текст
 *   4. Очищает текст от HTML/VTT-тегов (bold, italic, voice tags и т.д.)
 *   5. Возвращает чистый PHP-массив, готовый для:
 *      - Сохранения в MySQL (таблица subtitle_cues)
 *      - Прямой отправки как JSON на фронтенд
 *
 * ФОРМАТ VTT-ФАЙЛА (Напоминание):
 *
 *   WEBVTT
 *   
 *   1
 *   00:00:02.500 --> 00:00:06.000
 *   Hallo, wie geht es dir?
 *   
 *   2
 *   00:00:06.500 --> 00:00:10.500
 *   Guten Morgen! <b>Einen Kaffee</b>, bitte.
 *
 * ИСПОЛЬЗОВАНИЕ:
 *
 *   require_once 'VttParser.php';
 *   
 *   $parser = new VttParser();
 *   $cues   = $parser->parseFile('/path/to/subtitles.vtt');
 *   // $cues → [ { start_time: 2.5, end_time: 6.0, text: "...", text_clean: "..." }, ... ]
 *
 * ============================================================================
 */

class VttParser
{
    /**
     * Парсит VTT-файл и возвращает массив реплик (cues).
     *
     * @param  string $filePath  Абсолютный путь к .vtt файлу
     * @return array  Массив ассоциативных массивов, каждый содержит:
     *                - cue_index   (int)    Порядковый номер реплики
     *                - start_time  (float)  Время начала в секундах
     *                - end_time    (float)  Время окончания в секундах
     *                - text        (string) Оригинальный текст (может содержать теги)
     *                - text_clean  (string) Очищенный текст (без тегов)
     *
     * @throws InvalidArgumentException  Если файл не существует или имеет неверный формат
     */
    public function parseFile(string $filePath): array
    {
        // ─── Валидация файла ──────────────────────────────────────────
        if (!file_exists($filePath)) {
            throw new InvalidArgumentException(
                "VTT-файл не найден: {$filePath}"
            );
        }

        if (!is_readable($filePath)) {
            throw new InvalidArgumentException(
                "Нет прав на чтение VTT-файла: {$filePath}"
            );
        }

        // Читаем содержимое файла
        $rawContent = file_get_contents($filePath);

        if ($rawContent === false) {
            throw new InvalidArgumentException(
                "Не удалось прочитать VTT-файл: {$filePath}"
            );
        }

        return $this->parseString($rawContent);
    }

    /**
     * Парсит строку в формате VTT и возвращает массив реплик.
     * Полезно, когда содержимое VTT уже загружено (из БД, из textarea и т.д.).
     *
     * @param  string $vttContent  Содержимое VTT-файла как строка
     * @return array  Массив реплик (структура как у parseFile)
     */
    public function parseString(string $vttContent): array
    {
        $cues = [];

        // ─── Шаг 1: Нормализация переводов строк ─────────────────────
        // VTT-файлы могут использовать \r\n (Windows), \r (Mac) или \n (Unix)
        $content = str_replace(["\r\n", "\r"], "\n", $vttContent);

        // ─── Шаг 2: Удаление BOM (Byte Order Mark) ──────────────────
        // Некоторые текстовые редакторы добавляют невидимый BOM в начало файла
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        // ─── Шаг 3: Проверка заголовка WEBVTT ────────────────────────
        if (!preg_match('/^WEBVTT/i', trim($content))) {
            throw new InvalidArgumentException(
                'Неверный формат: файл не начинается с заголовка WEBVTT'
            );
        }

        // ─── Шаг 4: Удаление секции STYLE и NOTE ────────────────────
        // Секции STYLE и NOTE не содержат субтитров, удаляем их
        $content = preg_replace('/STYLE\s*\n.*?\n\n/s', "\n\n", $content);
        $content = preg_replace('/NOTE\s*\n.*?\n\n/s', "\n\n", $content);

        // ─── Шаг 5: Разбиение на блоки ──────────────────────────────
        // Каждый cue-блок отделён двойным переводом строки
        $blocks = preg_split('/\n{2,}/', $content);

        $cueIndex = 0;

        foreach ($blocks as $block) {
            $block = trim($block);

            // Пропускаем пустые блоки и заголовок WEBVTT
            if (empty($block) || preg_match('/^WEBVTT/i', $block)) {
                continue;
            }

            // Пропускаем блоки STYLE и NOTE (на случай если они не были удалены)
            if (preg_match('/^(STYLE|NOTE)\b/i', $block)) {
                continue;
            }

            // ─── Шаг 6: Парсинг одного cue-блока ────────────────────
            $parsedCue = $this->parseSingleCue($block, $cueIndex);

            if ($parsedCue !== null) {
                $cues[] = $parsedCue;
                $cueIndex++;
            }
        }

        return $cues;
    }

    /**
     * Парсит один блок реплики (cue).
     * 
     * Формат блока может быть:
     *   Вариант A (с идентификатором):
     *     1
     *     00:00:02.500 --> 00:00:06.000
     *     Текст реплики
     *
     *   Вариант B (без идентификатора):
     *     00:00:02.500 --> 00:00:06.000
     *     Текст реплики
     *
     *   Вариант C (с позиционированием):
     *     00:00:02.500 --> 00:00:06.000 position:50% line:80%
     *     Текст реплики
     *
     * @param  string $block    Текст одного cue-блока
     * @param  int    $index    Порядковый номер
     * @return array|null       Распарсенный cue или null при ошибке
     */
    private function parseSingleCue(string $block, int $index): ?array
    {
        $lines = explode("\n", $block);

        // ─── Найти строку с таймкодом (содержит " --> ") ─────────────
        $timecodeLineIndex = null;
        
        foreach ($lines as $i => $line) {
            if (str_contains($line, '-->')) {
                $timecodeLineIndex = $i;
                break;
            }
        }

        // Если строки с таймкодом нет — это не cue-блок (возможно, метаданные)
        if ($timecodeLineIndex === null) {
            return null;
        }

        // ─── Извлечь таймкоды ────────────────────────────────────────
        $timecodeLine = $lines[$timecodeLineIndex];

        // Регулярное выражение для парсинга таймкода VTT
        // Поддерживает форматы: HH:MM:SS.mmm и MM:SS.mmm
        $pattern = '/(\d{1,2}:)?(\d{2}):(\d{2}\.\d{1,3})\s*-->\s*(\d{1,2}:)?(\d{2}):(\d{2}\.\d{1,3})/';
        
        if (!preg_match($pattern, $timecodeLine, $matches)) {
            return null; // Таймкод не распознан
        }

        // Конвертируем таймкоды в секунды (float)
        $startTime = $this->timecodeToSeconds(
            $matches[1] ?? '',
            $matches[2],
            $matches[3]
        );

        $endTime = $this->timecodeToSeconds(
            $matches[4] ?? '',
            $matches[5],
            $matches[6]
        );

        // ─── Извлечь текст реплики ──────────────────────────────────
        // Текст находится на всех строках после строки с таймкодом
        $textLines = array_slice($lines, $timecodeLineIndex + 1);
        $textRaw   = implode("\n", $textLines);
        $textRaw   = trim($textRaw);

        // Если текст пустой — пропускаем
        if (empty($textRaw)) {
            return null;
        }

        // Создаём очищенную версию текста (без HTML/VTT-тегов)
        $textClean = $this->cleanVttText($textRaw);

        return [
            'cue_index'  => $index,
            'start_time' => round($startTime, 3),
            'end_time'   => round($endTime, 3),
            'text'       => $textRaw,
            'text_clean' => $textClean,
        ];
    }

    /**
     * Конвертирует VTT-таймкод в секунды (float).
     *
     * @param  string $hours    Часы (может быть пустой строкой)
     * @param  string $minutes  Минуты
     * @param  string $seconds  Секунды с миллисекундами (напр. "02.500")
     * @return float  Время в секундах
     */
    private function timecodeToSeconds(string $hours, string $minutes, string $seconds): float
    {
        // Убираем двоеточие из часов, если оно есть (напр. "01:" → "01")
        $h = (int) rtrim($hours, ':');
        $m = (int) $minutes;
        $s = (float) $seconds;

        return ($h * 3600) + ($m * 60) + $s;
    }

    /**
     * Очищает текст реплики от VTT-разметки и HTML-тегов.
     *
     * VTT поддерживает следующие теги внутри текста:
     *   <b>...</b>         — жирный
     *   <i>...</i>         — курсив  
     *   <u>...</u>         — подчёркнутый
     *   <c.classname>...</c> — CSS-класс
     *   <v Имя>...</v>     — указание говорящего (voice tag)
     *   <ruby>...<rt>...</rt></ruby> — руби-аннотация
     *   <lang ru>...</lang> — указание языка
     *
     * Все эти теги удаляются, остаётся чистый текст.
     *
     * @param  string $text  Оригинальный текст реплики
     * @return string        Очищенный текст
     */
    private function cleanVttText(string $text): string
    {
        // Удаляем VTT-специфичные теги: <v Speaker>, <c.class>, <lang xx>
        $clean = preg_replace('/<v\s+[^>]*>/', '', $text);
        $clean = preg_replace('/<c\.[^>]*>/',   '', $clean);
        $clean = preg_replace('/<lang\s+[^>]*>/', '', $clean);

        // Удаляем все оставшиеся HTML/XML-теги
        $clean = strip_tags($clean);

        // Декодируем HTML-сущности (&amp; → &, &lt; → < и т.д.)
        $clean = html_entity_decode($clean, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Нормализуем пробелы (убираем двойные, trim)
        $clean = preg_replace('/\s+/', ' ', $clean);
        $clean = trim($clean);

        return $clean;
    }

    /**
     * Объединяет две языковые дорожки субтитров в единый JSON,
     * который ожидает фронтенд Deutschblitz.
     *
     * Фронтенд ожидает формат:
     *   [
     *     {
     *       "time": 2.5,
     *       "duration": 3.5,
     *       "text_de": "Hallo, wie geht es dir?",
     *       "text_ru": "Привет, как дела?"
     *     },
     *     ...
     *   ]
     *
     * @param  array $cuesDe  Разобранные реплики немецкой дорожки
     * @param  array $cuesRu  Разобранные реплики русской дорожки
     * @return array           Объединённый массив в формате фронтенда
     */
    public function mergeBilingual(array $cuesDe, array $cuesRu): array
    {
        $merged = [];

        foreach ($cuesDe as $i => $cueDe) {
            $entry = [
                'time'     => $cueDe['start_time'],
                'duration' => round($cueDe['end_time'] - $cueDe['start_time'], 3),
                'text_de'  => $cueDe['text_clean'],
                'text_ru'  => '',  // По умолчанию пусто
            ];

            // Ищем соответствующую русскую реплику по индексу
            if (isset($cuesRu[$i])) {
                $entry['text_ru'] = $cuesRu[$i]['text_clean'];
            } else {
                // Если по индексу не совпало — ищем по времени (fuzzy match)
                foreach ($cuesRu as $cueRu) {
                    // Если время начала совпадает с точностью до 0.5 секунды
                    if (abs($cueRu['start_time'] - $cueDe['start_time']) < 0.5) {
                        $entry['text_ru'] = $cueRu['text_clean'];
                        break;
                    }
                }
            }

            $merged[] = $entry;
        }

        return $merged;
    }

    /**
     * Сохраняет разобранные реплики (cues) в таблицу subtitle_cues в MySQL.
     *
     * @param  PDO   $pdo      Подключение к базе данных
     * @param  int   $trackId  ID дорожки субтитров (из таблицы subtitle_tracks)
     * @param  array $cues     Массив разобранных реплик
     * @return int              Количество вставленных строк
     */
    public function saveCuesToDB(PDO $pdo, int $trackId, array $cues): int
    {
        // Сначала удаляем старые реплики этой дорожки (на случай перезагрузки)
        $deleteStmt = $pdo->prepare('DELETE FROM db_subtitle_cues WHERE track_id = ?');
        $deleteStmt->execute([$trackId]);

        // Подготавливаем INSERT-запрос
        $insertStmt = $pdo->prepare(
            'INSERT INTO db_subtitle_cues (track_id, cue_index, start_time, end_time, text_content, text_clean)
             VALUES (:track_id, :cue_index, :start_time, :end_time, :text_content, :text_clean)'
        );

        $count = 0;

        foreach ($cues as $cue) {
            $insertStmt->execute([
                ':track_id'     => $trackId,
                ':cue_index'    => $cue['cue_index'],
                ':start_time'   => $cue['start_time'],
                ':end_time'     => $cue['end_time'],
                ':text_content' => $cue['text'],
                ':text_clean'   => $cue['text_clean'],
            ]);
            $count++;
        }

        // Обновляем флаг cues_parsed в таблице db_subtitle_tracks
        $updateStmt = $pdo->prepare(
            'UPDATE db_subtitle_tracks SET cues_parsed = 1 WHERE id = ?'
        );
        $updateStmt->execute([$trackId]);

        return $count;
    }
}
