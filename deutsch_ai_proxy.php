<?php
// API Proxy for DeutschBlitz AI Assistant
// The OpenAI key is stored SERVER-SIDE in portal_settings — never exposed to the browser.
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['error' => 'Only POST']); exit; }

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/includes/ai_service.php';

if (!isLoggedIn()) { echo json_encode(['error' => 'Требуется авторизация']); exit; }

$body    = json_decode(file_get_contents('php://input'), true) ?: [];
$action  = $body['action']  ?? '';
$message = trim((string) ($body['message'] ?? ''));
$context = $body['context'] ?? 'german_correction';

// Rate-limit (после парсинга body — чтобы вернуть исходное сообщение)
$quota = ai_check_quota((int) currentUserId(), 'deutsch');
if (!$quota['ok']) {
    echo json_encode([
        'mock'        => true,
        'correctedDe' => $message,
        'explainRu'   => $quota['error'] ?? 'Превышена квота ИИ.',
        'hasErrors'   => false,
    ]);
    exit;
}

if (!$message) { echo json_encode(['error' => 'Пустой запрос']); exit; }

// Get API key from DB portal_settings
$apiKey = get_setting('openai_api_key', '');
if (!$apiKey) {
    // Fallback: check config
    $cfg = require __DIR__ . '/config.php';
    $apiKey = $cfg['openai_api_key'] ?? '';
}

if (!$apiKey) {
    // Return a helpful mock response
    echo json_encode([
        'mock' => true,
        'correctedDe' => $message,
        'explainRu'   => 'API ключ не настроен. Обратитесь к администратору для активации ИИ-ассистента.',
        'hasErrors'   => false,
    ]);
    exit;
}

// System prompt based on context
$systemPrompt = match($context) {
    'german_correction' => 'Du bist ein Deutschlehrer. Der Nutzer schreibt auf Deutsch — korrigiere Fehler und erkläre auf Russisch. Antworte immer als JSON: {"correctedDe": "...", "explainRu": "...", "hasErrors": true/false}. Sei freundlich und motivierend.',
    'german_translate'  => 'Übersetze den deutschen Text ins Russische. Gib auch Grammatikerklärungen. JSON: {"translation": "...", "grammar": "..."}',
    'german_question'   => 'Du bist ein Deutschlehrer. Beantworte die Frage des Schülers auf Russisch klar und einfach. JSON: {"answer": "..."}',
    default             => 'Du bist ein hilfreicher Deutschlehrer. Antworte als JSON {"response": "..."}',
};

try {
    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => json_encode([
            'model'           => 'gpt-4o-mini',
            'messages'        => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user',   'content' => $message],
            ],
            'response_format' => ['type' => 'json_object'],
            'max_tokens'      => 600,
            'temperature'     => 0.4,
        ]),
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $raw  = curl_exec($ch);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($err) throw new \Exception('cURL: ' . $err);

    $data = json_decode($raw, true);
    if (!empty($data['error'])) throw new \Exception($data['error']['message']);

    $result = json_decode($data['choices'][0]['message']['content'] ?? '{}', true);

    // Засчитываем удачный запрос в квоту
    ai_record_usage((int) currentUserId(), 'deutsch');

    echo json_encode(array_merge(['mock' => false], $result ?: ['response' => $raw]));

} catch (\Throwable $e) {
    echo json_encode([
        'mock'        => true,
        'correctedDe' => $message,
        'explainRu'   => 'Сервис временно недоступен. Попробуйте позже. (' . $e->getMessage() . ')',
        'hasErrors'   => false,
    ]);
}
