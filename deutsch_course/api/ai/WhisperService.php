<?php
/**
 * ============================================================================
 * DEUTSCHBLITZ — WhisperService
 * Интеграция с OpenAI Whisper API через нативный cURL.
 * Извлекает пословные таймкоды (Word-level timestamps).
 * ============================================================================
 */

declare(strict_types=1);

namespace Deutschblitz\AI;

use CURLFile;
use RuntimeException;

require_once __DIR__ . '/AIPipelineConfig.php';

class WhisperService
{
    private const API_URL = 'https://api.openai.com/v1/audio/transcriptions';

    /**
     * Шаг 3: Отправка MP3-файла в OpenAI Whisper API.
     *
     * @param string $audioPath Абсолютный путь к извлеченному .mp3 файлу
     * @param string $languageCode Исходный язык аудио (например, 'de')
     * @return array Массив распознанных слов со структурой: [['word' => 'Hallo', 'start' => 0.5, 'end' => 0.8], ...]
     * @throws RuntimeException При сетевых ошибках или отказах API
     */
    public function transcribeAudio(string $audioPath, string $languageCode = 'de'): array
    {
        if (!file_exists($audioPath)) {
            throw new RuntimeException('Аудиофайл для отправки в Whisper API не найден.');
        }

        $apiKey = AIPipelineConfig::OPENAI_API_KEY;
        if ($apiKey === 'YOUR_OPENAI_API_KEY' || empty($apiKey)) {
            throw new RuntimeException('Не настроен OPENAI_API_KEY в конфигурации AIPipelineConfig.php.');
        }

        // Подготовка данных для Multipart POST запроса
        $postFields = [
            'file'            => new CURLFile($audioPath, 'audio/mpeg', basename($audioPath)),
            'model'           => 'whisper-1',
            'language'        => $languageCode,
            // Запрашиваем расширенный JSON, чтобы получить доступ к детальным таймкодам
            'response_format' => 'verbose_json',
            // КЛЮЧЕВАЯ ФИЧА: Указываем ИИ-модели разбивать временные метки на уровень отдельных слов
            'timestamp_granularities[]' => 'word'
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => self::API_URL,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $apiKey
            ],
            // Увеличиваем таймаут, так как обработка аудио нейросетью занимает время
            CURLOPT_TIMEOUT        => 120,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        // 1. Обработка сетевых ошибок cURL
        if ($response === false) {
            throw new RuntimeException('Сетевая ошибка cURL при запросе к Whisper API: ' . $curlError);
        }

        // Декодируем ответ
        $responseData = json_decode($response, true);

        // 2. Обработка ошибок со стороны OpenAI (например, неверный ключ, перегрузка)
        if ($httpCode !== 200) {
            $errorMessage = $responseData['error']['message'] ?? 'Неизвестная ошибка API';
            throw new RuntimeException(sprintf('OpenAI Whisper API вернул ошибку (HTTP %d): %s', $httpCode, $errorMessage));
        }

        // 3. Проверка наличия массива слов в ответе
        if (!isset($responseData['words']) || !is_array($responseData['words'])) {
            throw new RuntimeException('Ответ Whisper API не содержит массива пословных меток (words).');
        }

        return $responseData['words'];
    }
}
