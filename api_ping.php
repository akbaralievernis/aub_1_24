<?php
declare(strict_types=1);

// Background ping to update last_seen
require_once __DIR__ . '/bootstrap.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit;
}

try {
    db_query('UPDATE users SET last_seen = NOW() WHERE id = ?', [currentUserId()]);
    echo '{"ok":true}';
} catch (\Throwable) {
    http_response_code(500);
    echo '{"ok":false}';
}
