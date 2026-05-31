<?php
declare(strict_types=1);
http_response_code(404);
require_once __DIR__ . '/bootstrap.php';
const PAGE_TITLE = 'Страница не найдена';
const PAGE_DESC  = 'Извините, мы не смогли найти запрошенную страницу.';
include __DIR__ . '/includes/header.php';
?>

<section class="container narrow" style="padding: 60px 0; text-align: center;">
    <div class="card" style="padding: 56px 40px;">
        <div style="font-size: 88px; line-height: 1; margin-bottom: 16px;">🛰️</div>
        <h1 style="font-size: clamp(36px, 8vw, 72px); margin-bottom: 8px;">404</h1>
        <p class="text-muted" style="font-size: 18px; margin-bottom: 28px;">
            Кажется, эта страница улетела в космос.
        </p>
        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
            <a href="/index.php" class="btn btn-lg">← На главную</a>
            <a href="/dashboard.php" class="btn btn-lg btn-secondary">В кабинет</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
