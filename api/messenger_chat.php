<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Нужна авторизация']);
    exit;
}

$currentUserId = currentUserId();
$pdo = db();

$action = $_GET['action'] ?? 'fetch';

if ($action === 'send') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Метод не поддерживается']);
        exit;
    }

    $csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!csrf_validate($csrfToken)) {
        http_response_code(400);
        echo json_encode(['error' => 'Недействительный CSRF-токен']);
        exit;
    }

    $receiverId = (int)($_POST['receiver_id'] ?? 0);
    if ($receiverId <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Неверный получатель']);
        exit;
    }

    $msg = trim($_POST['message'] ?? '');
    $filePath = null;
    if (!empty($_FILES['attachment']['name'])) {
        $up = upload_file('attachment', 'uploads/chat');
        if ($up) {
            $filePath = $up['path'];
        }
    }

    if ($msg === '' && $filePath === null) {
        http_response_code(400);
        echo json_encode(['error' => 'Пустое сообщение']);
        exit;
    }

    // Вставляем сообщение
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, file_path) VALUES (?, ?, ?, ?)");
    $stmt->execute([$currentUserId, $receiverId, $msg, $filePath]);
    $msgId = (int)$pdo->lastInsertId();

    // Оповещаем получателя
    notify($receiverId, 'message', 'Новое сообщение', 'У вас новое сообщение от ' . currentUserName(), 'messenger.php?id=' . $currentUserId);

    // Получаем созданное сообщение для возврата
    $message = db_first("SELECT * FROM messages WHERE id = ?", [$msgId]);
    if ($message) {
        $message['time_formatted'] = date('H:i', strtotime($message['created_at']));
        $message['date_formatted'] = date('d.m.Y', strtotime($message['created_at']));
    }

    echo json_encode(['success' => true, 'message' => $message]);
    exit;

} else {
    // Fetch action
    $receiverId = (int)($_GET['receiver_id'] ?? 0);
    $lastId = (int)($_GET['last_id'] ?? 0);

    if ($receiverId <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Неверный получатель']);
        exit;
    }

    // Помечаем сообщения от получателя как прочитанные
    $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ? AND is_read = 0")
        ->execute([$currentUserId, $receiverId]);

    // Достаем новые сообщения
    $messages = db_all("
        SELECT * FROM messages 
        WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
          AND id > ?
        ORDER BY id ASC
    ", [$currentUserId, $receiverId, $receiverId, $currentUserId, $lastId]);

    foreach ($messages as &$m) {
        $m['time_formatted'] = date('H:i', strtotime($m['created_at']));
        $m['date_formatted'] = date('d.m.Y', strtotime($m['created_at']));
    }

    // Также вернем онлайн-статус собеседника
    $otherUser = db_first("SELECT id, last_seen FROM users WHERE id = ?", [$receiverId]);
    $isOnline = false;
    $onlineStatus = 'Не в сети';
    if ($otherUser && $otherUser['last_seen']) {
        $diff = time() - strtotime($otherUser['last_seen']);
        if ($diff < 300) {
            $isOnline = true;
            $onlineStatus = 'В СЕТИ';
        } else {
            $onlineStatus = 'Был(а) ' . time_ago($otherUser['last_seen']);
        }
    }

    echo json_encode([
        'success' => true,
        'messages' => $messages,
        'is_online' => $isOnline,
        'online_status' => $onlineStatus
    ]);
    exit;
}
