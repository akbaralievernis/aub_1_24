<?php
declare(strict_types=1);
http_response_code(500);
// Не подключаем bootstrap намеренно — страница должна работать даже при сломанной БД.
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#e50914">
    <title>Что-то пошло не так — OkuSpace</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
    <main class="container narrow" style="padding-top: 80px;">
        <div class="card" style="padding: 56px 40px; text-align: center;">
            <div style="font-size: 88px; margin-bottom: 16px;">⚠️</div>
            <h1 style="font-size: 36px; margin-bottom: 12px;">Ой! Что-то сломалось</h1>
            <p style="color: #475569; font-size: 16px; margin-bottom: 28px;">
                Мы уже разбираемся. Попробуйте обновить страницу или вернуться позже.
            </p>
            <a href="/index.php" class="btn btn-lg">← На главную</a>
        </div>
    </main>
</body>
</html>
