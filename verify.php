<?php
declare(strict_types=1);
require_once 'bootstrap.php';

$token = trim((string) ($_GET['token'] ?? ''));
$ok = false;
$msg = '';

if ($token === '' || !ctype_xdigit($token)) {
    $msg = 'Неверная или просроченная ссылка подтверждения.';
} else {
    $user = db_first('SELECT id, full_name, verified_at FROM users WHERE verification_token = ?', [$token]);

    if (!$user) {
        $msg = 'Эта ссылка недействительна. Возможно, e-mail уже подтверждён.';
    } elseif ($user['verified_at']) {
        $ok = true;
        $msg = 'Этот e-mail уже подтверждён ранее.';
    } else {
        db_query(
            'UPDATE users SET verified_at = NOW(), verification_token = NULL WHERE id = ?',
            [$user['id']],
        );
        $ok = true;
        $msg = 'Спасибо, ' . e((string) $user['full_name']) . '! E-mail подтверждён.';
    }
}

const PAGE_TITLE = 'Подтверждение e-mail';
include 'includes/header.php';
?>

<div class="container narrow" style="padding-top: 60px;">
    <div class="card auth-card" style="text-align:center;">
        <div style="font-size:64px;margin-bottom:16px;"><?= $ok ? '✅' : '⚠️' ?></div>
        <h1 style="font-size:28px;margin-bottom:12px;">
            <?= $ok ? 'E-mail подтверждён' : 'Не удалось подтвердить' ?>
        </h1>
        <p class="text-muted" style="margin-bottom:24px;"><?= $msg ?></p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
            <a href="/dashboard.php" class="btn">В кабинет</a>
            <a href="/index.php" class="btn btn-ghost">На главную</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
