<?php
/**
 * ============================================================================
 * DEUTSCHBLITZ — Главный Orchestrator AI-пайплайна (process-video.php)
 * Эндпоинт: POST /api/ai/process-video.php
 * 
 * Алгоритм работы:
 *   1. Загрузка видеофайла
 *   2. Извлечение аудио (FFmpeg)
 *   3. Запрос пословных таймкодов (Whisper API)
 *   4. Контекстно-зависимый смарт-перевод (OpenAI Chat API)
 *   5. Сохранение результатов в MySQL через транзакцию
 *   6. Возврат готового JSON для JS-плеера
 * ============================================================================
 */

declare(strict_types=1);

namespace Deutschblitz\AI;

use Exception;
use PDO;

require_once __DIR__ . '/AIPipelineConfig.php';
require_once __DIR__ . '/DatabaseService.php';
require_once __DIR__ . '/VideoProcessor.php';
require_once __DIR__ . '/WhisperService.php';
require_once __DIR__ . '/TranslationService.php';

// ─── ТОЛЬКО POST-ЗАПРОСЫ ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Метод не поддерживается. Используйте POST.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Инициализация сервисов
$dbService  = new DatabaseService();
$pdo        = $dbService->getPDO();
$processor  = new VideoProcessor();
$whisper    = new WhisperService();
$translator = new TranslationService();

$trackId = null;

try {
    // Получаем ID видео из формы (к какому уроку привязываем субтитры)
    $videoId = isset($_POST['video_id']) ? (int) $_POST['video_id'] : 1;

    // ─── ШАГ 1: Загрузка видео ──────────────────────────────────────────────
    if (!isset($_FILES['video_file'])) {
        throw new Exception('Файл не был передан в поле video_file.');
    }
    $videoDestPath = $processor->uploadVideo($_FILES['video_file']);

    // Создаем запись в реестре задач со статусом processing
    $stmtInit = $pdo->prepare('INSERT INTO ai_generated_tracks (video_id, original_file, audio_file, status) VALUES (?, ?, ?, ?)');
    $stmtInit->execute([$videoId, $videoDestPath, '', 'processing']);
    $trackId = (int) $pdo->lastInsertId();

    // ─── ШАГ 2: Извлечение аудио (FFmpeg) ──────────────────────────────────
    $audioDestPath = $processor->extractAudio($videoDestPath);

    // Обновляем путь к аудиофайлу в БД
    $stmtUpdateAudio = $pdo->prepare('UPDATE ai_generated_tracks SET audio_file = ? WHERE id = ?');
    $stmtUpdateAudio->execute([$audioDestPath, $trackId]);

    // ─── ШАГ 3: Запрос в OpenAI Whisper API (Таймкоды слов) ─────────────────
    $wordsData = $whisper->transcribeAudio($audioDestPath, 'de');

    // ─── ШАГ 4: Контекстный смарт-перевод (OpenAI API) ──────────────────────
    $translations = $translator->translateWordsContextually($wordsData, 'ru');

    // ─── ШАГ 5: Форматирование вывода и транзакционное сохранение в БД ──────
    // Открываем транзакцию для максимальной скорости пакетной вставки (ACID)
    $pdo->beginTransaction();

    $stmtInsertWord = $pdo->prepare(
        'INSERT INTO ai_word_cues (track_id, word_index, start_time, end_time, word_de, word_ru, confidence) 
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );

    $finalJsonResponse = [];

    foreach ($wordsData as $index => $item) {
        $start = (float) ($item['start'] ?? 0.0);
        $end   = (float) ($item['end'] ?? 0.0);
        $wordDe = trim($item['word'] ?? '');
        $wordRu = trim($translations[$index] ?? '');

        // Пропускаем пустые слова
        if ($wordDe === '') {
            continue;
        }

        // Вставляем в базу данных
        $stmtInsertWord->execute([
            $trackId,
            $index,
            $start,
            $end,
            $wordDe,
            $wordRu,
            1.000 // Уверенность по умолчанию
        ]);

        // Формируем структуру элемента массива, которую точно ожидает JS-плеер
        $finalJsonResponse[] = [
            'start'   => round($start, 3),
            'end'     => round($end, 3),
            'word_de' => $wordDe,
            'word_ru' => $wordRu
        ];
    }

    // Успешно фиксируем изменения в базе данных
    $pdo->commit();

    // Обновляем статус задачи на completed
    $stmtComplete = $pdo->prepare('UPDATE ai_generated_tracks SET status = ? WHERE id = ?');
    $stmtComplete->execute(['completed', $trackId]);

    // ─── ШАГ 6: Возврат итогового JSON ответа ───────────────────────────────
    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($finalJsonResponse, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;

} catch (Exception $e) {
    // Если транзакция была открыта, но произошла ошибка — откатываем изменения
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Если запись в реестре была создана, помечаем ее как ошибочную
    if ($trackId !== null) {
        $stmtFail = $pdo->prepare('UPDATE ai_generated_tracks SET status = ?, error_message = ? WHERE id = ?');
        $stmtFail->execute(['failed', $e->getMessage(), $trackId]);
    }

    // Логируем ошибку для разработчика
    error_log('AI Pipeline Error (Track ID ' . ($trackId ?? 'none') . '): ' . $e->getMessage());

    // Возвращаем клиенту понятный JSON с описанием сбоя
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'error'   => 'Ошибка ИИ-пайплайна: ' . $e->getMessage(),
        'hint'    => 'Убедитесь, что ключи OpenAI настроены в api/ai/AIPipelineConfig.php и FFmpeg доступен.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
