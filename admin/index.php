<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

const ADMIN_PAGE_TITLE = 'Обзор';
include __DIR__ . '/header.php';

// Recent signups
$recentUsers = db_all(
    'SELECT * FROM users ORDER BY created_at DESC LIMIT 8'
);

// Recent projects
$recentProjects = db_all(
    'SELECT p.title, p.status, p.created_at, u.full_name
     FROM projects p JOIN users u ON u.id = p.user_id
     ORDER BY p.created_at DESC LIMIT 6'
);
?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">

    <!-- Recent users -->
    <div style="background:var(--surface);border-radius:20px;padding:24px;border:1px solid var(--border);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
            <h3 style="font-size:16px;font-weight:800;">👥 Новые пользователи</h3>
            <a href="/admin/users.php" class="btn btn-sm btn-ghost">Все →</a>
        </div>
        <div style="display:flex;flex-direction:column;gap:10px;">
            <?php foreach ($recentUsers as $u):
                $role = UserRole::tryFrom((string) $u['role']) ?? UserRole::Student;
            ?>
            <div style="display:flex;align-items:center;gap:12px;padding:10px;border-radius:12px;background:var(--surface-2);">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode((string) $u['full_name']) ?>&background=e50914&color=fff&size=60"
                     style="width:36px;height:36px;border-radius:10px;" alt="">
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:700;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e((string) $u['full_name']) ?></div>
                    <div style="font-size:12px;color:var(--text-muted);"><?= e((string) $u['email']) ?></div>
                </div>
                <?= $role->badge() ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Recent projects -->
    <div style="background:var(--surface);border-radius:20px;padding:24px;border:1px solid var(--border);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
            <h3 style="font-size:16px;font-weight:800;">📁 Последние проекты</h3>
        </div>
        <div style="display:flex;flex-direction:column;gap:10px;">
            <?php foreach ($recentProjects as $p): ?>
            <div style="display:flex;align-items:center;gap:12px;padding:10px;border-radius:12px;background:var(--surface-2);">
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:700;font-size:14px;"><?= e($p['title']) ?></div>
                    <div style="font-size:12px;color:var(--text-muted);">👤 <?= e($p['full_name']) ?> · <?= time_ago($p['created_at']) ?></div>
                </div>
                <?= project_status_badge($p['status']) ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
