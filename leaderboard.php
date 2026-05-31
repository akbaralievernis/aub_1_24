<?php
declare(strict_types=1);

require_once 'bootstrap.php';
requireAuth();

// Leaderboard: top students by likes and projects
$topByLikes = db_all(
    'SELECT u.id, u.full_name, u.last_seen,
            sp.avatar_path, sp.specialty, sp.skills,
            COUNT(sl.id) AS like_count
     FROM users u
     LEFT JOIN student_profiles sp ON sp.user_id = u.id
     LEFT JOIN student_likes sl ON sl.to_user_id = u.id
     WHERE u.role = ?
     GROUP BY u.id
     ORDER BY like_count DESC, u.full_name ASC
     LIMIT 20',
    [UserRole::Student->value]
);

$topByProjects = db_all(
    'SELECT u.id, u.full_name, u.last_seen,
            sp.avatar_path, sp.specialty,
            COUNT(p.id) AS project_count,
            AVG(NULLIF(p.grade, "")) AS avg_grade
     FROM users u
     LEFT JOIN student_profiles sp ON sp.user_id = u.id
     LEFT JOIN projects p ON p.user_id = u.id AND p.is_public = 1 AND p.status = ?
     WHERE u.role = ?
     GROUP BY u.id
     ORDER BY project_count DESC, u.full_name ASC
     LIMIT 20',
    [ProjectStatus::Approved->value, UserRole::Student->value]
);

// Total stats
$totalStudents = (int) db_value("SELECT COUNT(*) FROM users WHERE role = 'student'");
$totalProjects = (int) db_value("SELECT COUNT(*) FROM projects WHERE is_public = 1");
$onlineCount   = (int) db_value("SELECT COUNT(*) FROM users WHERE last_seen > DATE_SUB(NOW(), INTERVAL 5 MINUTE) AND role = 'student'");

const PAGE_TITLE = 'Рейтинг студентов';
include 'includes/header.php';
?>

<div class="section-header" style="margin-bottom: 32px;">
    <div>
        <h1 class="section-title">🏆 Рейтинг студентов</h1>
        <p class="text-muted" style="margin-top: 6px;">АУБ-1-24 · Топ по активности и результатам</p>
    </div>
</div>

<!-- Stats strip -->
<div class="grid-3" style="margin-bottom: 40px;">
    <div class="stat-card" style="text-align: center;">
        <div class="stat-value" style="color: var(--primary);"><?= $totalStudents ?></div>
        <div class="stat-label">Студентов</div>
    </div>
    <div class="stat-card" style="text-align: center;">
        <div class="stat-value" style="color: #10b981;"><?= $totalProjects ?></div>
        <div class="stat-label">Проектов</div>
    </div>
    <div class="stat-card" style="text-align: center;">
        <div class="stat-value" style="color: #3b82f6;"><?= $onlineCount ?></div>
        <div class="stat-label">Онлайн сейчас</div>
    </div>
</div>

<div class="grid-2" style="align-items: start;">
    <!-- By Likes -->
    <div>
        <h2 style="font-size: 20px; font-weight: 800; margin-bottom: 16px;">❤️ Топ по лайкам</h2>
        <div style="display: flex; flex-direction: column; gap: 10px;">
            <?php foreach ($topByLikes as $i => $s):
                $medals  = ['🥇', '🥈', '🥉'];
                $medal   = $medals[$i] ?? '';
                $isOnline = !empty($s['last_seen']) && (time() - strtotime((string) $s['last_seen'])) < 300;
                $avatar   = $s['avatar_path'] ?: 'https://ui-avatars.com/api/?name=' . urlencode((string) $s['full_name']) . '&background=e50914&color=fff&size=80';
            ?>
                <a href="/student.php?id=<?= (int) $s['id'] ?>"
                   class="card card-flat"
                   style="display: flex; align-items: center; gap: 14px; padding: 16px 20px; text-decoration: none; color: inherit; <?= $i < 3 ? 'border-left: 3px solid var(--primary);' : '' ?>">

                    <div style="font-size: 20px; width: 28px; text-align: center; flex-shrink: 0;">
                        <?= $medal ?: '#' . ($i + 1) ?>
                    </div>

                    <div style="position: relative; flex-shrink: 0;">
                        <img src="<?= e((string) $avatar) ?>"
                             style="width:44px;height:44px;border-radius:12px;object-fit:cover;"
                             alt="<?= e((string) $s['full_name']) ?>">
                        <?php if ($isOnline): ?>
                            <span style="position:absolute;bottom:-2px;right:-2px;width:12px;height:12px;background:#10b981;border-radius:50%;border:2px solid white;"></span>
                        <?php endif; ?>
                    </div>

                    <div style="flex: 1; min-width: 0;">
                        <div style="font-weight: 700; font-size: 15px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            <?= e((string) $s['full_name']) ?>
                        </div>
                        <div class="text-muted" style="font-size: 13px;">
                            <?= e((string) ($s['specialty'] ?? 'МФТИТ ОшГУ')) ?>
                        </div>
                    </div>

                    <div style="text-align: right; flex-shrink: 0;">
                        <div style="font-size: 20px; font-weight: 800; color: var(--primary);">
                            <?= (int) $s['like_count'] ?>
                        </div>
                        <div class="text-muted" style="font-size: 11px;">лайков</div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- By Projects -->
    <div>
        <h2 style="font-size: 20px; font-weight: 800; margin-bottom: 16px;">📁 Топ по проектам</h2>
        <div style="display: flex; flex-direction: column; gap: 10px;">
            <?php foreach ($topByProjects as $i => $s):
                $medals = ['🥇', '🥈', '🥉'];
                $medal  = $medals[$i] ?? '';
                $isOnline = !empty($s['last_seen']) && (time() - strtotime((string) $s['last_seen'])) < 300;
                $avatar   = $s['avatar_path'] ?: 'https://ui-avatars.com/api/?name=' . urlencode((string) $s['full_name']) . '&background=3b82f6&color=fff&size=80';
            ?>
                <a href="/student.php?id=<?= (int) $s['id'] ?>"
                   class="card card-flat"
                   style="display: flex; align-items: center; gap: 14px; padding: 16px 20px; text-decoration: none; color: inherit; <?= $i < 3 ? 'border-left: 3px solid #3b82f6;' : '' ?>">

                    <div style="font-size: 20px; width: 28px; text-align: center; flex-shrink: 0;">
                        <?= $medal ?: '#' . ($i + 1) ?>
                    </div>

                    <div style="position: relative; flex-shrink: 0;">
                        <img src="<?= e((string) $avatar) ?>"
                             style="width:44px;height:44px;border-radius:12px;object-fit:cover;"
                             alt="<?= e((string) $s['full_name']) ?>">
                        <?php if ($isOnline): ?>
                            <span style="position:absolute;bottom:-2px;right:-2px;width:12px;height:12px;background:#10b981;border-radius:50%;border:2px solid white;"></span>
                        <?php endif; ?>
                    </div>

                    <div style="flex: 1; min-width: 0;">
                        <div style="font-weight: 700; font-size: 15px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            <?= e((string) $s['full_name']) ?>
                        </div>
                        <div class="text-muted" style="font-size: 13px;">
                            <?= e((string) ($s['specialty'] ?? 'МФТИТ ОшГУ')) ?>
                        </div>
                    </div>

                    <div style="text-align: right; flex-shrink: 0;">
                        <div style="font-size: 20px; font-weight: 800; color: #3b82f6;">
                            <?= (int) $s['project_count'] ?>
                        </div>
                        <div class="text-muted" style="font-size: 11px;">проектов</div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
