<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';
require_once __DIR__ . '/../includes/totp.php';

$userId = currentUserId();
$user   = db_first('SELECT email, full_name, totp_secret, totp_enabled FROM users WHERE id = ?', [$userId]);

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$msg    = '';
$msgType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $msg = 'CSRF ошибка'; $msgType = 'error';
    } else {
        if ($action === 'enable') {
            $secret = trim((string) ($_POST['secret'] ?? ''));
            $code   = trim((string) ($_POST['code'] ?? ''));
            if ($secret && Totp::verify($secret, $code)) {
                db_query('UPDATE users SET totp_secret = ?, totp_enabled = 1 WHERE id = ?', [$secret, $userId]);
                $msg = '✅ 2FA включён! Теперь при входе будет запрашиваться код.'; $msgType = 'ok';
                $user = db_first('SELECT email, full_name, totp_secret, totp_enabled FROM users WHERE id = ?', [$userId]);
            } else {
                $msg = 'Неверный код. Проверьте, что часы на устройстве синхронизированы.'; $msgType = 'error';
            }
        } elseif ($action === 'disable') {
            db_query('UPDATE users SET totp_secret = NULL, totp_enabled = 0 WHERE id = ?', [$userId]);
            $msg = '2FA отключён.'; $msgType = 'info';
            $user = db_first('SELECT email, full_name, totp_secret, totp_enabled FROM users WHERE id = ?', [$userId]);
        }
    }
}

// Генерация нового секрета (для отображения, не сохраняем пока юзер не подтвердит код)
$newSecret = ($user['totp_enabled'] ?? 0)
    ? null
    : ($_POST['secret'] ?? Totp::generateSecret());

$qrUri = null;
if ($newSecret) {
    $uri    = Totp::provisioningUri($newSecret, (string) $user['email'], 'OkuSpace');
    // Используем публичный QR-генератор (без зависимостей)
    $qrUri  = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($uri);
}

const ADMIN_PAGE_TITLE = 'Двухфакторная аутентификация';
include __DIR__ . '/header.php';
?>

<style>
.tfa-grid { display: grid; grid-template-columns: 240px 1fr; gap: 32px; align-items: start; }
@media (max-width: 720px) { .tfa-grid { grid-template-columns: 1fr; } }
.tfa-qr {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--r-md);
    padding: 16px;
    text-align: center;
}
.tfa-qr img { width: 100%; height: auto; }
.tfa-secret {
    font-family: ui-monospace, monospace;
    background: var(--surface-2);
    border: 1px dashed var(--border-dark);
    padding: 10px 14px;
    border-radius: var(--r-sm);
    font-size: 16px;
    letter-spacing: 0.1em;
    text-align: center;
    user-select: all;
}
</style>

<div class="card" style="padding:32px;max-width:760px;">
    <h1 style="margin-bottom:8px;">🔐 Двухфакторная аутентификация</h1>
    <p class="text-muted" style="margin-bottom:24px;">
        Защищает вашу админ-учётку: при входе понадобится код из приложения Google Authenticator, Authy или 1Password.
    </p>

    <?php if ($msg): ?>
        <div class="msg <?= e($msgType) ?>"><span><?= $msg ?></span></div>
    <?php endif; ?>

    <?php if ($user['totp_enabled']): ?>
        <div class="msg ok"><i class="fi fi-rr-shield-check"></i><span><b>2FA активен</b> — ваш аккаунт защищён.</span></div>

        <form method="POST" style="margin-top:24px;">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="disable">
            <button type="submit" class="btn btn-danger" data-confirm="Отключить 2FA? Это снизит безопасность вашего аккаунта.">
                Отключить 2FA
            </button>
        </form>

    <?php else: ?>
        <div class="tfa-grid">
            <div class="tfa-qr">
                <img src="<?= e($qrUri) ?>" alt="QR-код" loading="lazy">
            </div>
            <div>
                <h3 style="font-size:16px;margin-bottom:12px;">Как настроить:</h3>
                <ol style="padding-left:18px;line-height:1.8;color:var(--text-muted);font-size:14px;">
                    <li>Установите приложение: <b>Google Authenticator</b>, <b>Authy</b> или <b>1Password</b>.</li>
                    <li>Отсканируйте QR-код или введите секрет вручную:</li>
                </ol>

                <p class="tfa-secret" data-copy="<?= e($newSecret) ?>" title="Кликните, чтобы выделить и скопировать">
                    <?= chunk_split(e($newSecret), 4, ' ') ?>
                </p>

                <form method="POST" style="margin-top:20px;">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="enable">
                    <input type="hidden" name="secret" value="<?= e($newSecret) ?>">

                    <label for="code">Введите 6-значный код из приложения:</label>
                    <input type="text" id="code" name="code" required
                           inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                           autocomplete="one-time-code"
                           placeholder="000000"
                           style="text-align:center;font-size:22px;letter-spacing:0.3em;font-family:ui-monospace,monospace;">

                    <button type="submit" class="btn" style="margin-top:14px;width:100%;">
                        Включить 2FA
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>
