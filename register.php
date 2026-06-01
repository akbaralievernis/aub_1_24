<?php
declare(strict_types=1);

require_once 'bootstrap.php';

if (isLoggedIn()) redirect('dashboard.php');

$request = new Request();
$error   = '';

if ($request->isPost()) {
    if (!csrf_validate($request->csrf())) {
        $error = 'Ошибка безопасности (CSRF).';
    } else {
        $fullName  = $request->string('full_name');
        $email     = $request->string('email');
        $groupName = $request->string('group_name');
        $password  = (string) $request->post('password', '');

        if ($fullName === '' || $email === '' || $groupName === '' || $password === '') {
            $error = 'Пожалуйста, заполните все поля.';
        } elseif (mb_strlen($fullName) < 2) {
            $error = 'ФИО слишком короткое.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Введите корректный email.';
        } elseif (strlen($password) < 10) {
            $error = 'Пароль должен быть не менее 10 символов.';
        } elseif (password_strength($password) < 3) {
            $error = 'Пароль слишком простой. Используйте заглавные, цифры и спецсимволы.';
        } elseif (db_value('SELECT COUNT(*) FROM users WHERE email = ?', [$email]) > 0) {
            $error = 'Этот email уже зарегистрирован.';
        } else {
            try {
                $pdo = db();
                $pdo->beginTransaction();

                $config = require __DIR__ . '/config.php';
                $hash   = password_hash($password, PASSWORD_BCRYPT, ['cost' => $config['bcrypt_cost']]);

                $verifyToken = bin2hex(random_bytes(32));

                // ✨ Первый зарегистрированный пользователь автоматически становится админом.
                // Так удобнее настраивать сайт — не нужно лезть в БД руками.
                $isFirstUser = (int) db_value('SELECT COUNT(*) FROM users') === 0;
                $role        = $isFirstUser ? UserRole::Admin->value : UserRole::Student->value;

                // Админу — сразу верифицированный email (без письма)
                $verifiedAt = $isFirstUser ? date('Y-m-d H:i:s') : null;

                $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role, verification_token, verified_at) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$fullName, $email, $hash, $role, $verifyToken, $verifiedAt]);

                $userId = (int) $pdo->lastInsertId();

                $pdo->prepare('INSERT INTO student_profiles (user_id, group_name) VALUES (?, ?)')
                    ->execute([$userId, $groupName]);

                $pdo->commit();

                log_activity($userId, 'user_joined', 'user', $userId);

                // Отправляем письмо подтверждения (если SMTP настроен — иначе тихо игнорится)
                $verifyUrl = (
                    ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http')
                    . '://' . ($_SERVER['HTTP_HOST'] ?? 'okuspace.local')
                    . '/verify.php?token=' . $verifyToken
                );
                if (function_exists('send_mail')) {
                    @send_mail(
                        $email,
                        'Подтвердите регистрацию в OkuSpace',
                        '<p>Привет, <b>' . e($fullName) . '</b>!</p>' .
                        '<p>Спасибо за регистрацию в OkuSpace. Подтвердите ваш e-mail, чтобы получить полный доступ:</p>' .
                        '<p><a href="' . e($verifyUrl) . '" style="background:#e50914;color:#fff;padding:10px 22px;border-radius:8px;font-weight:700;text-decoration:none;">Подтвердить e-mail →</a></p>' .
                        '<p style="font-size:12px;color:#64748b;">Если кнопка не работает: ' . e($verifyUrl) . '</p>',
                    );
                }

                auth_login([
                    'id'        => $userId,
                    'full_name' => $fullName,
                    'role'      => $role,
                ]);

                if ($isFirstUser) {
                    flash_set('success', '👑 Вы зарегистрированы как первый АДМИНИСТРАТОР сайта. Зайдите в /admin/ для настроек.');
                } else {
                    flash_set('success', 'Добро пожаловать, ' . $fullName . '! 🎉');
                }
                redirect('dashboard.php');

            } catch (\Throwable $e) {
                $pdo->rollBack();
                $error = 'Ошибка при регистрации. Попробуйте ещё раз.';
            }
        }
    }
}

const PAGE_TITLE = 'Регистрация';
include 'includes/header.php';
?>

<div class="container narrow" style="padding-top: 60px;">
    <div class="card" style="padding: 48px 40px;">

        <div style="text-align: center; margin-bottom: 32px;">
            <div style="font-size: 48px; margin-bottom: 12px;">🚀</div>
            <h1 style="font-size: 28px; margin-bottom: 6px;">Создать аккаунт</h1>
            <p class="text-muted">Для студентов ОшГУ</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="msg error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="/register.php" novalidate id="regForm">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-group">
                <label for="full_name">Полное имя (ФИО)</label>
                <input type="text" id="full_name" name="full_name" required
                       autocomplete="name"
                       placeholder="Иванов Иван Иванович"
                       value="<?= e($request->string('full_name')) ?>">
            </div>

            <div class="form-group">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" required
                       autocomplete="email"
                       placeholder="example@oshsu.kg"
                       value="<?= e($request->string('email')) ?>">
            </div>

            <div class="form-group">
                <label for="group_name">Академическая группа</label>
                <input type="text" id="group_name" name="group_name" required
                       placeholder="Напр: ПМИ-2-24, АУБ-1-24..."
                       value="<?= e($request->string('group_name')) ?>"
                       list="groupSuggestions">
                <datalist id="groupSuggestions">
                    <option value="АУБ-1-24">
                    <option value="ПМИ-2-24">
                    <option value="ИНФ-1-23">
                    <option value="ЭКО-1-24">
                </datalist>
                <small style="font-size: 11px; color: var(--text-muted);">Введите название своей группы. Она появится в вашем профиле.</small>
            </div>

            <div class="form-group">
                <label for="password">Пароль</label>
                <input type="password" id="password" name="password" required
                       minlength="10"
                       autocomplete="new-password"
                       placeholder="Минимум 10 символов · A-z, 0-9, спецсимвол"
                       oninput="checkStrength(this.value)">
                <div class="strength-bar">
                    <div class="strength-fill" id="strengthFill"></div>
                </div>
                <small id="strengthText" style="font-size: 12px; color: var(--text-muted); margin-top: 4px; display: block;"></small>
            </div>

            <button type="submit" class="btn w100" style="padding: 16px;">
                Зарегистрироваться →
            </button>
        </form>

        <p style="text-align: center; margin-top: 24px; color: var(--text-muted); font-size: 14px;">
            Уже есть аккаунт?
            <a href="/login.php" style="color: var(--primary); font-weight: 700;">Войти</a>
            &nbsp;|&nbsp;
            <a href="/register_teacher.php" style="color: var(--primary); font-weight: 700;">Регистрация преподавателя</a>
        </p>
    </div>
</div>

<script>
function checkStrength(password) {
    const fill = document.getElementById('strengthFill');
    const text = document.getElementById('strengthText');

    let score = 0;
    if (password.length >= 6)  score++;
    if (password.length >= 10) score++;
    if (/[A-Z]/.test(password) && /[a-z]/.test(password)) score++;
    if (/\d/.test(password)) score++;
    if (/[^A-Za-z0-9]/.test(password)) score++;

    const levels = [
        { pct: 0,   color: '#e5e7eb', label: '' },
        { pct: 20,  color: '#ef4444', label: '🔴 Очень слабый' },
        { pct: 40,  color: '#f97316', label: '🟠 Слабый' },
        { pct: 60,  color: '#eab308', label: '🟡 Средний' },
        { pct: 80,  color: '#22c55e', label: '🟢 Надёжный' },
        { pct: 100, color: '#16a34a', label: '✅ Отличный' },
    ];

    const lvl = levels[Math.min(score, 5)];
    fill.style.width    = lvl.pct + '%';
    fill.style.background = lvl.color;
    text.textContent    = lvl.label;
}
</script>

<?php include 'includes/footer.php'; ?>
