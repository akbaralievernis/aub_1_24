<?php
declare(strict_types=1);

require_once 'bootstrap.php';
require_once __DIR__ . '/includes/totp.php';

if (isLoggedIn()) redirect('dashboard.php');

$request = new Request();
$error   = '';
$ip      = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

// Шаг 2: пользователь уже ввёл пароль и есть pending 2FA
$pending2fa = $_SESSION['_pending_2fa'] ?? null;

if ($request->isPost()) {
    if (!auth_check_rate_limit($ip)) {
        $remaining = auth_remaining_lockout($ip);
        $error = sprintf('Слишком много попыток. Подождите %d мин.', (int) ceil($remaining / 60));
    } elseif (!csrf_validate($request->csrf())) {
        $error = 'Ошибка безопасности (CSRF).';
    } elseif ($pending2fa) {
        // === Шаг 2: проверяем TOTP ===
        $code = trim((string) $request->post('totp', ''));
        $user = db_first('SELECT * FROM users WHERE id = ?', [$pending2fa['user_id']]);

        if ($user && Totp::verify((string) $user['totp_secret'], $code)) {
            unset($_SESSION['_pending_2fa']);
            auth_clear_attempts($ip);
            auth_login($user);
            $role = UserRole::tryFrom($user['role']) ?? UserRole::Student;
            flash_set('success', 'Добро пожаловать, ' . $user['full_name'] . '!');
            redirect($role->redirectTarget());
        } else {
            auth_record_attempt($ip);
            $error = 'Неверный код 2FA.';
        }
    } else {
        // === Шаг 1: email + пароль ===
        $email    = $request->string('email');
        $password = $request->post('password', '');

        if ($email === '' || $password === '') {
            $error = 'Пожалуйста, заполните все поля.';
        } else {
            $user = db_first('SELECT * FROM users WHERE email = ?', [$email]);

            if ($user && password_verify((string) $password, $user['password_hash'])) {
                if (!empty($user['totp_enabled'])) {
                    // Включён 2FA — переключаемся на ввод кода
                    $_SESSION['_pending_2fa'] = ['user_id' => (int) $user['id']];
                    $pending2fa = $_SESSION['_pending_2fa'];
                } else {
                    auth_clear_attempts($ip);
                    auth_login($user);
                    $role = UserRole::tryFrom($user['role']) ?? UserRole::Student;
                    flash_set('success', 'Добро пожаловать, ' . $user['full_name'] . '!');
                    redirect($role->redirectTarget());
                }
            } else {
                auth_record_attempt($ip);
                $error = 'Неверный email или пароль.';
            }
        }
    }
}

const PAGE_TITLE = 'Вход';
include 'includes/header.php';
?>

<div class="container narrow" style="padding-top: 60px;">
    <div class="card" style="padding: 48px 40px;">

        <div style="text-align: center; margin-bottom: 32px;">
            <div style="font-size: 48px; margin-bottom: 12px;">🎓</div>
            <h1 style="font-size: 28px; margin-bottom: 6px;">Вход в портал</h1>
            <p class="text-muted">АУБ-1-24 · МФТИТ ОшГУ</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="msg error"><i class="fi fi-rr-exclamation"></i><span><?= e($error) ?></span></div>
        <?php endif; ?>

        <?php if ($pending2fa): ?>
            <form method="POST" action="/login.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="form-group">
                    <label for="totp">🔐 Код 2FA из приложения</label>
                    <input type="text" id="totp" name="totp" required
                           inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                           autocomplete="one-time-code"
                           autofocus
                           placeholder="000000"
                           style="text-align:center;font-size:22px;letter-spacing:0.3em;font-family:ui-monospace,monospace;">
                    <small class="text-muted">Откройте Google Authenticator / Authy и введите текущий код.</small>
                </div>
                <button type="submit" class="btn w100">Подтвердить →</button>
                <p class="auth-footer">
                    <a href="?cancel=1" style="color:var(--text-muted);">← Отменить вход</a>
                </p>
            </form>
            <?php if (isset($_GET['cancel'])) { unset($_SESSION['_pending_2fa']); header('Location:/login.php'); exit; } ?>
        <?php else: ?>

        <form method="POST" action="/login.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-group">
                <label for="email">E-mail</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    required
                    autocomplete="email"
                    placeholder="example@oshsu.kg"
                    value="<?= e($request->string('email')) ?>"
                >
            </div>

            <div class="form-group">
                <label for="password">Пароль</label>
                <div style="position: relative;">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                    >
                    <button type="button" id="togglePwd"
                            style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:18px;color:var(--text-muted);"
                            aria-label="Показать пароль">
                        👁
                    </button>
                </div>
            </div>

            <button type="submit" class="btn w100" style="padding: 16px;">
                Войти →
            </button>
        </form>

        <p style="text-align: center; margin-top: 24px; color: var(--text-muted); font-size: 14px;">
            Нет аккаунта?
            <a href="/register.php" style="color: var(--primary); font-weight: 700;">Студент</a>
            &nbsp;/&nbsp;
            <a href="/register_teacher.php" style="color: var(--primary); font-weight: 700;">Преподаватель</a>
        </p>
        <?php endif; /* pending2fa */ ?>
    </div>
</div>

<script>
document.getElementById('togglePwd')?.addEventListener('click', function () {
    const pwd = document.getElementById('password');
    const show = pwd.type === 'password';
    pwd.type = show ? 'text' : 'password';
    this.textContent = show ? '🙈' : '👁';
});
</script>

<?php include 'includes/footer.php'; ?>
