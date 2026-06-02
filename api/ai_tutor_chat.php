<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../includes/ai_service.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Метод не поддерживается']);
    exit;
}

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Нужна авторизация']);
    exit;
}

$currentUserId = currentUserId();
$pdo = db();

// Проверка премиум статуса
$isPremium = (bool)db_value("SELECT is_premium FROM users WHERE id = ?", [$currentUserId]);
if (!$isPremium && !isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'ИИ-Ассистент доступен только для пользователей с Premium статусом.']);
    exit;
}

// Чтение входных данных (поддерживаем POST-формы и JSON)
$input = $_POST;
if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
    $rawInput = json_decode(file_get_contents('php://input'), true);
    if (is_array($rawInput)) {
        $input = $rawInput;
    }
}

$csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!csrf_validate($csrfToken)) {
    http_response_code(400);
    echo json_encode(['error' => 'Недействительный CSRF-токен']);
    exit;
}

$prompt = trim($input['prompt'] ?? '');
if ($prompt === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Сообщение не может быть пустым']);
    exit;
}

$systemPrompt = "Ты - опытный наставник и помощник студента в IT университете (ОшГУ). Твоя цель - не просто дать готовый ответ или код, а направить студента, указать на ошибки, объяснить концепцию или создать структуру программы/презентации, чтобы он сам понял суть. Отвечай подробно и структурированно, используя markdown для списков и блоков кода.";

// Получаем ответ ИИ
$aiResponse = callOpenAI($prompt, $systemPrompt);

// Безопасное форматирование markdown-подобного ответа
$formattedResponse = htmlspecialchars($aiResponse);
$formattedResponse = preg_replace('/```(.*?)```/s', '<pre><code>$1</code></pre>', $formattedResponse);
$formattedResponse = preg_replace('/`(.*?)`/', '<code>$1</code>', $formattedResponse);
$formattedResponse = nl2br($formattedResponse);

echo json_encode([
    'success' => true,
    'prompt' => $prompt,
    'response' => $formattedResponse
]);
