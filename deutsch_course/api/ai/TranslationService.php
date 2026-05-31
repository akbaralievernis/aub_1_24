<?php
/**
 * ============================================================================
 * DEUTSCHBLITZ — TranslationService
 * Осуществляет смарт-перевод массива слов с учетом полного контекста предложений.
 * Использует OpenAI Chat API (gpt-4o-mini) в режиме JSON Object.
 * ============================================================================
 */

declare(strict_types=1);

namespace Deutschblitz\AI;

use RuntimeException;

require_once __DIR__ . '/AIPipelineConfig.php';

class TranslationService
{
    private const API_URL = 'https://api.openai.com/v1/chat/completions';

    /**
     * Шаг 4: Контекстно-зависимый перевод массива слов.
     *
     * @param array $wordsArray Массив слов от Whisper: [['word' => 'Hallo', 'start' => 0.5, ...], ...]
     * @param string $targetLang Язык перевода (по умолчанию 'ru')
     * @return array Массив переводов, строго соответствующий индексам входного массива
     * @throws RuntimeException При ошибках API или несовпадении размерности
     */
    public function translateWordsContextually(array $wordsArray, string $targetLang = 'ru'): array
    {
        if (empty($wordsArray)) {
            return [];
        }

        $apiKey = AIPipelineConfig::OPENAI_API_KEY;
        if ($apiKey === 'YOUR_OPENAI_API_KEY' || empty($apiKey)) {
            throw new RuntimeException('Не настроен OPENAI_API_KEY в конфигурации AIPipelineConfig.php.');
        }

        // Извлекаем только текстовые значения слов по порядку для отправки в промпт
        $originalWordsList = array_column($wordsArray, 'word');
        $wordsCount = count($originalWordsList);

        // Разбиваем на чанки, если слов слишком много (оптимизация контекстного окна)
        // Для видео до 10 минут обычно хватает одного запроса, но установим безопасный лимит
        $limit = 500; 
        if ($wordsCount > $limit) {
            // Если слов больше 500, рекурсивно обрабатываем чанками
            $chunks = array_chunk($wordsArray, $limit);
            $translatedList = [];
            foreach ($chunks as $chunk) {
                $translatedChunk = $this->translateWordsContextually($chunk, $targetLang);
                $translatedList = array_merge($translatedList, $translatedChunk);
            }
            return $translatedList;
        }

        // Формируем строковое представление массива для нейросети
        $jsonInputList = json_encode($originalWordsList, JSON_UNESCAPED_UNICODE);

        /**
         * Системный смарт-промпт (System Prompt).
         * Заставляет ИИ переводить слова не изолированно, а понимая общий смысл,
         * и гарантирует возврат строгого JSON со структурой ключа "translations".
         */
        $systemPrompt = sprintf(
            "You are an expert linguistic AI specialized in contextual sub-word translation from German to Russian. " .
            "You will receive a JSON array of words extracted sequentially from an audio stream. " .
            "TASK: Translate each individual word into Russian (%s), BUT ensure the translation reflects its exact contextual meaning in the full sentence. " .
            "CRITICAL RULES: " .
            "1. Output MUST be a valid JSON object containing exactly one key: 'translations'. " .
            "2. The value of 'translations' MUST be an array of strings. " .
            "3. The output array MUST have exactly the same number of elements (%d elements) as the input array. " .
            "4. Maintain a perfect 1-to-1 index mapping. Do not merge or split array items.",
            $targetLang,
            $wordsCount
        );

        $payload = [
            'model' => 'gpt-4o-mini', // Быстрая, дешевая и очень умная модель
            'messages' => [
                [
                    'role' => 'system',
                    'content' => $systemPrompt
                ],
                [
                    'role' => 'user',
                    'content' => $jsonInputList
                ]
            ],
            // Принудительно включаем режим JSON для защиты от текстового мусора в ответе
            'response_format' => ['type' => 'json_object'],
            'temperature' => 0.1 // Минимальная креативность для максимальной точности следования формату
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => self::API_URL,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey
            ],
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new RuntimeException('Сетевая ошибка cURL при запросе к OpenAI Chat API (перевод): ' . $curlError);
        }

        $responseData = json_decode($response, true);

        if ($httpCode !== 200) {
            $errorMessage = $responseData['error']['message'] ?? 'Неизвестная ошибка перевода';
            throw new RuntimeException(sprintf('OpenAI Chat API вернул ошибку (HTTP %d): %s', $httpCode, $errorMessage));
        }

        // Извлекаем текст ответа ассистента
        $rawContent = $responseData['choices'][0]['message']['content'] ?? '{}';
        $resultJson = json_decode($rawContent, true);

        if (!isset($resultJson['translations']) || !is_array($resultJson['translations'])) {
            throw new RuntimeException('Ответ ИИ-переводчика не содержит массива "translations" в JSON-объекте.');
        }

        $translations = $resultJson['translations'];

        // КРИТИЧЕСКАЯ ПРОВЕРКА: совпадает ли количество переведенных слов с исходным
        if (count($translations) !== $wordsCount) {
            throw new RuntimeException(sprintf(
                'Нарушение структуры ИИ: отправлено %d слов, а возвращено %d переводов. Синхронизация таймкодов невозможна.',
                $wordsCount,
                count($translations)
            ));
        }

        return $translations;
    }
}
