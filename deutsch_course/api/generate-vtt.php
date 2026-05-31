<?php
/**
 * ============================================================================
 * DEUTSCHBLITZ — VTT Generator (Текст → VTT)
 * ============================================================================
 *
 * Утилита для генерации VTT-файла из обычного текстового файла
 * или массива строк. Полезна, когда у вас есть текстовый транскрипт
 * без таймкодов.
 *
 * Алгоритм:
 *   Каждая строка текста получает одинаковый интервал времени.
 *   Например, при durationPerLine=3.0:
 *     строка 1 → 00:00:00.000 --> 00:00:03.000
 *     строка 2 → 00:00:03.000 --> 00:00:06.000
 *     ...
 *
 * ИСПОЛЬЗОВАНИЕ (командная строка):
 *   php cli/generate-vtt.php --input=transcript.txt --output=subtitles/new_de.vtt --duration=3
 *
 * ИЛИ через HTTP (для теста):
 *   GET /api/generate-vtt.php?lines[]=Hallo&lines[]=Wie geht es dir?
 * ============================================================================
 */

// Если запущено из командной строки (CLI)
if (PHP_SAPI === 'cli') {
    $options = getopt('', ['input:', 'output:', 'duration:']);

    $inputFile  = $options['input'] ?? null;
    $outputFile = $options['output'] ?? null;
    $duration   = (float) ($options['duration'] ?? 3.0);

    if (!$inputFile || !$outputFile) {
        echo "Использование:\n";
        echo "  php generate-vtt.php --input=transcript.txt --output=subtitles/out.vtt [--duration=3]\n";
        exit(1);
    }

    if (!file_exists($inputFile)) {
        echo "Файл не найден: {$inputFile}\n";
        exit(1);
    }

    $lines = file($inputFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $vttContent = generateVttFromLines($lines, $duration);

    $outputDir = dirname($outputFile);
    if (!is_dir($outputDir)) {
        mkdir($outputDir, 0755, true);
    }

    file_put_contents($outputFile, $vttContent);
    echo "✅ VTT-файл создан: {$outputFile}\n";
    echo "   Строк: " . count($lines) . "\n";
    echo "   Длительность на строку: {$duration}с\n";
    echo "   Общая длительность: " . (count($lines) * $duration) . "с\n";
    exit(0);
}

// Если запущено через HTTP (GET-запрос для тестирования)
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError(405, 'Используйте GET для генерации VTT.');
}

$linesInput = $_GET['lines'] ?? '';
$duration   = (float) ($_GET['duration'] ?? 3.0);

if (is_string($linesInput)) {
    // Может быть JSON-массив или строка с переводом строки
    $decoded = json_decode($linesInput, true);
    if (is_array($decoded)) {
        $lines = $decoded;
    } else {
        $lines = explode("\n", $linesInput);
    }
} else {
    $lines = (array) $linesInput;
}

$lines = array_filter(array_map('trim', $lines));

if (empty($lines)) {
    jsonError(400, 'Передайте хотя бы одну строку текста.', [
        'example' => '/api/generate-vtt.php?lines[]=Hallo&lines[]=Wie geht es dir?&duration=3'
    ]);
}

$vttContent = generateVttFromLines($lines, $duration);

// Возвращаем как .vtt файл
header('Content-Type: text/vtt; charset=utf-8');
header('Content-Disposition: attachment; filename="generated_subtitles.vtt"');
echo $vttContent;
exit;


/**
 * Генерирует содержимое VTT-файла из массива строк.
 *
 * @param  array  $lines            Массив текстовых строк (реплик)
 * @param  float  $secondsPerLine   Длительность одной строки в секундах
 * @return string                   Содержимое VTT-файла
 */
function generateVttFromLines(array $lines, float $secondsPerLine = 3.0): string
{
    $vtt = "WEBVTT\nKind: captions\nLanguage: de\n\n";

    foreach ($lines as $i => $line) {
        $line = trim($line);
        if (empty($line)) continue;

        $startTime = $i * $secondsPerLine;
        $endTime   = ($i + 1) * $secondsPerLine;

        $vtt .= sprintf(
            "%d\n%s --> %s\n%s\n\n",
            $i + 1,
            formatTimecode($startTime),
            formatTimecode($endTime),
            $line
        );
    }

    return $vtt;
}

/**
 * Форматирует секунды в VTT-таймкод HH:MM:SS.mmm
 */
function formatTimecode(float $seconds): string
{
    $h = (int) floor($seconds / 3600);
    $m = (int) floor(($seconds % 3600) / 60);
    $s = $seconds - ($h * 3600) - ($m * 60);

    return sprintf('%02d:%02d:%06.3f', $h, $m, $s);
}
