<?php
declare(strict_types=1);
require_once 'bootstrap.php';
requireAuth();

$perPage = 30;
$page    = max(1, (int) ($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

$total = (int) db_value('SELECT COUNT(*) FROM activity_log');
$totalPages = max(1, (int) ceil($total / $perPage));

$rows = db_all(
    "SELECT a.*, u.full_name, u.role, sp.avatar_path
     FROM activity_log a
     JOIN users u ON u.id = a.user_id
     LEFT JOIN student_profiles sp ON sp.user_id = u.id
     ORDER BY a.created_at DESC
     LIMIT $perPage OFFSET $offset"
);

const PAGE_TITLE = 'Лента событий';
const PAGE_DESC  = 'Что происходит в OkuSpace — проекты, оценки, новые участники.';
include 'includes/header.php';
?>

<div class="section-header">
    <div>
        <h1 class="section-title"><i class="fi fi-rr-rss"></i> Лента событий</h1>
        <p class="text-muted" style="margin-top:6px;">Всё интересное, что происходит в группе</p>
    </div>
    <a href="dashboard.php" class="btn btn-sm btn-ghost">← В кабинет</a>
</div>

<?php if (empty($rows)): ?>
    <div class="empty-state">
        <div class="big-icon">📭</div>
        <h3>Пока событий нет</h3>
        <p>Когда кто-то загрузит проект или получит оценку — здесь появится запись.</p>
    </div>
<?php else: ?>
    <div style="display:flex;flex-direction:column;gap:12px;max-width:760px;margin:0 auto;">
        <?php foreach ($rows as $row):
            $avatar = $row['avatar_path']
                ?: 'https://ui-avatars.com/api/?name=' . urlencode((string) $row['full_name']) . '&background=e50914&color=fff&size=80';
            $icon = match ($row['action']) {
                'project_added', 'project_submitted' => '📁',
                'project_graded'                     => '⭐',
                'assignment_submitted'               => '📝',
                'user_joined'                        => '🎉',
                'photo_added'                        => '🖼️',
                'help_asked'                         => '🙋',
                default                              => '🔔',
            };
        ?>
            <article class="card" style="display:flex;gap:14px;align-items:flex-start;padding:18px 20px;">
                <img src="<?= e($avatar) ?>" alt="" loading="lazy"
                     style="width:44px;height:44px;border-radius:50%;flex-shrink:0;object-fit:cover;">
                <div style="flex:1;min-width:0;">
                    <div style="font-size:15px;line-height:1.5;"><?= $icon ?> <?= format_activity($row) ?></div>
                    <div class="text-muted" style="font-size:12px;margin-top:6px;">
                        <i class="fi fi-rr-clock"></i> <?= time_ago((string) $row['created_at']) ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Пагинация ленты">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>" rel="prev">← Назад</a>
            <?php endif; ?>
            <span class="current"><?= $page ?> / <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?>" rel="next">Вперёд →</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
