<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$request = new Request();

// ── Handle actions ──────────────────────────────────────────────────────────

if ($request->isPost() && csrf_validate($request->csrf())) {

    $action = $request->string('action');

    match($action) {
        'change_role' => (function() use ($request) {
            $id      = $request->int('user_id');
            $newRole = UserRole::tryFrom($request->string('new_role')) ?? UserRole::Student;
            if ($id !== currentUserId()) {
                db_query('UPDATE users SET role = ? WHERE id = ?', [$newRole->value, $id]);
                flash_set('success', 'Роль изменена на «' . $newRole->label() . '».');
            }
            redirect('/admin/users.php');
        })(),

        'reset_password' => (function() use ($request) {
            $id      = $request->int('user_id');
            $newPass = generate_password();
            $hash    = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
            db_query('UPDATE users SET password_hash = ? WHERE id = ?', [$hash, $id]);
            flash_set('success', "✅ Новый пароль для пользователя: {$newPass}");
            redirect('/admin/users.php');
        })(),

        'delete' => (function() use ($request) {
            $id = $request->int('user_id');
            if ($id === currentUserId()) {
                flash_set('error', 'Нельзя удалить самого себя.');
            } else {
                db_query('DELETE FROM users WHERE id = ?', [$id]);
                flash_set('success', 'Пользователь удалён.');
            }
            redirect('/admin/users.php');
        })(),

        'toggle_premium' => (function() use ($request) {
            $id = $request->int('user_id');
            db_query('UPDATE users SET is_premium = 1 - is_premium WHERE id = ?', [$id]);
            flash_set('success', 'Статус Premium изменён.');
            redirect('/admin/users.php');
        })(),

        default => null,
    };
}

// ── Filters ─────────────────────────────────────────────────────────────────
$search     = $request->string('search');
$filterRole = $request->query('role', '');
$page       = max(1, $request->int('page', 1));
$perPage    = 20;
$offset     = ($page - 1) * $perPage;

$where  = '1=1';
$params = [];

if ($search !== '') {
    $where   .= ' AND (full_name LIKE ? OR email LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if ($filterRole !== '') {
    $where   .= ' AND role = ?';
    $params[] = $filterRole;
}

$total = (int) db_value("SELECT COUNT(*) FROM users WHERE {$where}", $params);
$users = db_all("SELECT * FROM users WHERE {$where} ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}", $params);
$pages = (int) ceil($total / $perPage);

const ADMIN_PAGE_TITLE = 'Пользователи';
include __DIR__ . '/header.php';
?>

<!-- Filters -->
<form method="GET" style="display:flex;gap:12px;margin-bottom:24px;flex-wrap:wrap;align-items:flex-end;">
    <div style="flex:1;min-width:200px;">
        <label style="font-size:12px;font-weight:700;margin-bottom:4px;display:block;">Поиск</label>
        <input type="search" name="search" value="<?= e($search) ?>"
               placeholder="Имя или email..." style="margin:0;">
    </div>
    <div>
        <label style="font-size:12px;font-weight:700;margin-bottom:4px;display:block;">Роль</label>
        <select name="role" style="margin:0;">
            <option value="">Все роли</option>
            <?php foreach (UserRole::cases() as $r): ?>
                <option value="<?= $r->value ?>" <?= $filterRole === $r->value ? 'selected' : '' ?>>
                    <?= $r->label() ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-sm">🔍 Найти</button>
    <?php if ($search !== '' || $filterRole !== ''): ?>
        <a href="/admin/users.php" class="btn btn-sm btn-ghost">✕ Сбросить</a>
    <?php endif; ?>
    <span style="margin-left:auto;font-size:13px;color:var(--text-muted);align-self:center;">
        Найдено: <?= $total ?>
    </span>
</form>

<!-- Users table -->
<div style="background:var(--surface);border-radius:20px;border:1px solid var(--border);overflow:hidden;">
    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="background:var(--surface-2);font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--text-muted);">
                <th style="padding:14px 20px;text-align:left;">#</th>
                <th style="padding:14px 20px;text-align:left;">Пользователь</th>
                <th style="padding:14px 20px;text-align:left;">Email</th>
                <th style="padding:14px 20px;text-align:left;">Роль</th>
                <th style="padding:14px 20px;text-align:left;">Premium</th>
                <th style="padding:14px 20px;text-align:left;">Регистрация</th>
                <th style="padding:14px 20px;text-align:left;">Last seen</th>
                <th style="padding:14px 20px;text-align:right;">Действия</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u):
            $role     = UserRole::tryFrom((string) $u['role']) ?? UserRole::Student;
            $isOnline = !empty($u['last_seen']) && (time() - strtotime((string) $u['last_seen'])) < 300;
        ?>
            <tr style="border-top:1px solid var(--border);">
                <td style="padding:14px 20px;font-size:13px;color:var(--text-muted);"><?= (int) $u['id'] ?></td>
                <td style="padding:14px 20px;">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="position:relative;flex-shrink:0;">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode((string) $u['full_name']) ?>&background=e50914&color=fff&size=60"
                                 style="width:36px;height:36px;border-radius:10px;" alt="">
                            <?php if ($isOnline): ?>
                                <span style="position:absolute;bottom:-2px;right:-2px;width:10px;height:10px;background:#10b981;border-radius:50%;border:2px solid white;"></span>
                            <?php endif; ?>
                        </div>
                        <a href="/student.php?id=<?= (int) $u['id'] ?>" target="_blank"
                           style="font-weight:700;font-size:14px;color:var(--text);"><?= e((string) $u['full_name']) ?></a>
                    </div>
                </td>
                <td style="padding:14px 20px;font-size:13px;color:var(--text-muted);"><?= e((string) $u['email']) ?></td>
                <td style="padding:14px 20px;"><?= $role->badge() ?></td>
                <td style="padding:14px 20px;">
                    <?php if ($u['is_premium']): ?>
                        <span style="background:rgba(251,191,36,0.15);color:#d97706;padding:4px 10px;border-radius:12px;font-size:12px;font-weight:700;">⭐ Premium</span>
                    <?php else: ?>
                        <span style="color:var(--text-muted);font-size:12px;">—</span>
                    <?php endif; ?>
                </td>
                <td style="padding:14px 20px;font-size:13px;color:var(--text-muted);"><?= time_ago((string) $u['created_at']) ?></td>
                <td style="padding:14px 20px;font-size:13px;color:var(--text-muted);">
                    <?= !empty($u['last_seen']) ? time_ago((string) $u['last_seen']) : '—' ?>
                </td>
                <td style="padding:14px 20px;">
                    <div style="display:flex;gap:6px;justify-content:flex-end;flex-wrap:wrap;">

                        <!-- Toggle Premium -->
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="toggle_premium">
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <button type="submit" class="btn btn-sm <?= $u['is_premium'] ? '' : 'btn-ghost' ?>" 
                                    title="<?= $u['is_premium'] ? 'Убрать Premium' : 'Дать Premium' ?>">
                                <?= $u['is_premium'] ? '🌟' : '⭐' ?>
                            </button>
                        </form>

                        <!-- Change role -->
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="change_role">
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <select name="new_role" onchange="this.form.submit()"
                                    <?= $u['id'] === currentUserId() ? 'disabled' : '' ?>
                                    style="padding:6px 10px;border-radius:8px;border:1px solid var(--border-dark);font-size:12px;font-weight:600;">
                                <?php foreach (UserRole::cases() as $r): ?>
                                    <option value="<?= $r->value ?>" <?= $u['role'] === $r->value ? 'selected' : '' ?>>
                                        <?= $r->label() ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>

                        <?php if ($u['id'] !== currentUserId()): ?>
                        <!-- Reset password -->
                        <form method="POST" onsubmit="return confirm('Сбросить пароль?');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="reset_password">
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-ghost" title="Сброс пароля">🔑</button>
                        </form>

                        <!-- Delete -->
                        <form method="POST" onsubmit="return confirm('Удалить пользователя безвозвратно?');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger" title="Удалить">🗑</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if ($users === []): ?>
            <tr><td colspan="7" style="padding:48px;text-align:center;color:var(--text-muted);">Никого не найдено</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<?php if ($pages > 1): ?>
<div style="display:flex;gap:8px;margin-top:20px;justify-content:center;">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
        <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($filterRole) ?>"
           class="btn btn-sm <?= $i === $page ? '' : 'btn-ghost' ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
