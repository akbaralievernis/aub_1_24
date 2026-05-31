<?php
declare(strict_types=1);

/**
 * Простой OpenAI-клиент для серверной части OkuSpace.
 *
 * Ключ берётся в порядке приоритета:
 *   1. portal_settings.openai_api_key (через get_setting)
 *   2. config['openai_api_key']    (заполняется из env OPENAI_API_KEY или config.local.php)
 *
 * Никогда не возвращает ключ клиенту и не пишет его в логи.
 */

if (!function_exists('callOpenAI')) {

function _oku_openai_key(): string
{
    // 1. portal_settings (если функция доступна — она объявлена в helpers.php)
    if (function_exists('get_setting')) {
        $fromDb = trim((string) get_setting('openai_api_key', ''));
        if ($fromDb !== '') {
            return $fromDb;
        }
    }

    // 2. config / env
    $cfg = require __DIR__ . '/../config.php';
    return (string) ($cfg['openai_api_key'] ?? '');
}

/**
 * Проверить квоту пользователя на AI.
 *  - Не более AI_DAILY_LIMIT запросов за 24 ч
 *  - Между двумя запросами — минимум AI_COOLDOWN_SEC секунд
 *
 * Премиум-пользователи получают расширенный лимит.
 *
 * @return array{ok: bool, error?: string, remaining?: int}
 */
function ai_check_quota(int $userId, string $endpoint = 'general'): array
{
    if ($userId <= 0) {
        return ['ok' => false, 'error' => 'Нужна авторизация для использования ИИ.'];
    }

    // Премиум — больше квота
    $isPremium = false;
    try {
        $isPremium = (bool) db_value('SELECT is_premium FROM users WHERE id = ?', [$userId]);
    } catch (\Throwable) {}

    $limit       = $isPremium ? 200 : 50;
    $cooldownSec = $isPremium ? 1   : 3;

    try {
        // Cooldown
        $lastTs = db_value(
            'SELECT UNIX_TIMESTAMP(MAX(created_at)) FROM ai_usage WHERE user_id = ?',
            [$userId],
        );
        if ($lastTs && (time() - (int) $lastTs) < $cooldownSec) {
            $wait = $cooldownSec - (time() - (int) $lastTs);
            return ['ok' => false, 'error' => "Слишком часто. Подождите {$wait} с."];
        }

        // Дневной лимит
        $count = (int) db_value(
            'SELECT COUNT(*) FROM ai_usage WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)',
            [$userId],
        );
        if ($count >= $limit) {
            return [
                'ok'        => false,
                'error'     => "Достигнут дневной лимит ИИ ({$limit} запросов). Попробуйте завтра или активируйте Premium.",
                'remaining' => 0,
            ];
        }

        return ['ok' => true, 'remaining' => $limit - $count];
    } catch (\Throwable $e) {
        error_log('[OkuSpace AI quota] ' . $e->getMessage());
        return ['ok' => true]; // не блокируем при ошибке БД
    }
}

function ai_record_usage(int $userId, string $endpoint = 'general'): void
{
    if ($userId <= 0) return;
    try {
        db_query('INSERT INTO ai_usage (user_id, endpoint) VALUES (?, ?)', [$userId, $endpoint]);
    } catch (\Throwable $e) {
        error_log('[OkuSpace AI usage] ' . $e->getMessage());
    }
}

/**
 * Запрос к OpenAI Chat Completions.
 *
 * @return string Ответ модели или человекочитаемая ошибка (без секретов).
 */
function callOpenAI(
    string $prompt,
    string $systemPrompt = 'Ты — опытный преподаватель-наставник. Помогай студентам понять задачу, но не давай сразу готовый код. Подсказывай шагами.',
    string $model = 'gpt-4o-mini',
    float  $temperature = 0.7,
    int    $maxTokens = 800,
    int    $timeoutSec = 30,
    string $endpoint = 'general',
): string {
    // Rate-limit
    $userId = function_exists('currentUserId') ? (int) (currentUserId() ?? 0) : 0;
    $quota  = ai_check_quota($userId, $endpoint);
    if (!$quota['ok']) {
        return $quota['error'] ?? 'Превышена квота ИИ.';
    }

    $apiKey = _oku_openai_key();
    if ($apiKey === '') {
        return 'ИИ временно недоступен: ключ не настроен. Сообщите администратору.';
    }

    $payload = [
        'model'       => $model,
        'messages'    => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user',   'content' => $prompt],
        ],
        'temperature' => $temperature,
        'max_tokens'  => $maxTokens,
    ];

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    if ($ch === false) {
        return 'Не удалось инициализировать HTTP-клиент.';
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_TIMEOUT        => $timeoutSec,
        CURLOPT_CONNECTTIMEOUT => 10,
        // Включаем нормальную TLS-проверку (раньше было выключено — это утечка ключа).
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $response = curl_exec($ch);
    $errNo    = curl_errno($ch);
    $errMsg   = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errNo !== 0 || $response === false) {
        error_log('[OkuSpace AI] cURL err #' . $errNo . ': ' . $errMsg);
        return 'Сервис ИИ временно недоступен. Попробуйте позже.';
    }

    if ($httpCode >= 400) {
        error_log('[OkuSpace AI] HTTP ' . $httpCode . ' — ' . substr((string) $response, 0, 500));
        return 'Сервис ИИ вернул ошибку (' . $httpCode . '). Попробуйте позже.';
    }

    $data = json_decode((string) $response, true);
    if (!is_array($data)) {
        return 'Не удалось разобрать ответ ИИ.';
    }
    if (isset($data['error']['message'])) {
        error_log('[OkuSpace AI] API err: ' . $data['error']['message']);
        return 'ИИ сообщает об ошибке. Попробуйте позже.';
    }

    // Запись об использовании — только при УСПЕХЕ
    ai_record_usage($userId, $endpoint);

    return (string) ($data['choices'][0]['message']['content'] ?? 'Пустой ответ от ИИ.');
}

} // function_exists guard
