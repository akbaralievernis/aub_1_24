<?php
require_once 'bootstrap.php';

if (isLoggedIn()) redirect('dashboard.php');

$pdo   = db();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $error = 'Ошибка безопасности.';
    } else {
        $fullName    = trim($_POST['full_name'] ?? '');
        $email       = strtolower(trim($_POST['email'] ?? ''));
        $password    = $_POST['password'] ?? '';
        $inviteCode  = trim($_POST['invite_code'] ?? '');
        $correctCode = get_setting('teacher_invite_code', 'TEACHER2024');

        if ($fullName === '' || $email === '' || $password === '') {
            $error = 'Заполните все поля.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Некорректный email.';
        } elseif (strlen($password) < 8) {
            $error = 'Пароль должен быть не менее 8 символов.';
        } elseif ($inviteCode === '') {
            $error = 'Введите код-приглашение.';
        } elseif (!hash_equals($correctCode, $inviteCode)) {
            $error = '❌ Неверный код-приглашение. Уточните у администратора.';
        } else {
            $check = $pdo->prepare("SELECT id FROM users WHERE email=?");
            $check->execute([$email]);
            if ($check->fetch()) {
                $error = 'Этот email уже зарегистрирован.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                // Первый пользователь в системе становится админом, даже если регается как учитель
                $isFirstUser = (int) db_value('SELECT COUNT(*) FROM users') === 0;
                $role        = $isFirstUser ? 'admin' : 'teacher';

                $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role, verified_at) VALUES (?,?,?,?,NOW())")
                    ->execute([$fullName, $email, $hash, $role]);
                $newId = (int)$pdo->lastInsertId();
                $pdo->prepare("INSERT INTO student_profiles (user_id) VALUES (?)")->execute([$newId]);

                $_SESSION['user_id']   = $newId;
                $_SESSION['full_name'] = $fullName;
                $_SESSION['email']     = $email;
                $_SESSION['role']      = $role;

                if ($isFirstUser) {
                    flash_set('success', '👑 Вы зарегистрированы как АДМИНИСТРАТОР сайта. Зайдите в /admin/ для настроек.');
                    redirect('admin/index.php');
                } else {
                    flash_set('success', 'Добро пожаловать, ' . $fullName . '! Вы зарегистрированы как учитель.');
                    redirect('teacher_dashboard.php');
                }
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="form-section" style="max-width:480px;margin:40px auto;">
    <div class="glass-panel" style="padding:40px;border-radius:24px;border:1px solid rgba(229,9,20,0.1);">
        <div style="text-align:center;margin-bottom:32px;">
            <div style="font-size:48px;margin-bottom:12px;">👩‍🏫</div>
            <h2 style="font-size:26px;font-weight:800;margin-bottom:6px;">Регистрация учителя</h2>
            <p style="color:var(--text-muted);font-size:14px;">Для регистрации необходим код-приглашение</p>
        </div>

        <?php if ($error): ?><div class="msg error"><?= e($error) ?></div><?php endif; ?>

        <form method="POST" action="register_teacher.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-group" style="margin-bottom:16px;">
                <label for="full_name">ФИО</label>
                <input type="text" id="full_name" name="full_name" required
                       placeholder="Иванова Айгүл Асановна"
                       value="<?= e($_POST['full_name'] ?? '') ?>">
            </div>
            <div class="form-group" style="margin-bottom:16px;">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required
                       placeholder="teacher@oshsu.kg"
                       value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group" style="margin-bottom:16px;">
                <label for="password">Пароль (минимум 8 символов)</label>
                <input type="password" id="password" name="password" required minlength="8">
            </div>
            <div class="form-group" style="margin-bottom:24px;">
                <label for="invite_code">🔑 Код-приглашение</label>
                <input type="text" id="invite_code" name="invite_code" required
                       placeholder="Получите у администратора">
                <small style="color:var(--text-muted);">Уточните у администратора портала.</small>
            </div>

            <button type="submit" class="btn" style="width:100%;">Зарегистрироваться как учитель</button>
        </form>

        <p style="text-align:center;margin-top:20px;font-size:14px;color:var(--text-muted);">
            Вы студент? <a href="register.php" style="color:var(--primary);font-weight:600;">Обычная регистрация</a>
        </p>
        <p style="text-align:center;margin-top:8px;font-size:14px;color:var(--text-muted);">
            Уже есть аккаунт? <a href="login.php" style="color:var(--primary);font-weight:600;">Войти</a>
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
