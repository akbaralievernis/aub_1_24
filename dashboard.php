<?php
declare(strict_types=1);

require_once 'bootstrap.php';
requireAuth();

if (isTeacher()) redirect('teacher_dashboard.php');

$pdo    = db();
$userId = currentUserId();
$role   = currentRole();

// Stats using new db_value helper
$projectCount       = (int) db_value('SELECT COUNT(*) FROM projects WHERE user_id = ?', [$userId]);
$gradedCount        = (int) db_value('SELECT COUNT(*) FROM projects WHERE user_id = ? AND grade IS NOT NULL', [$userId]);
$pendingAssignments = (int) db_value(
    'SELECT COUNT(*) FROM assignments a
     WHERE a.is_active = 1
     AND a.id NOT IN (SELECT assignment_id FROM assignment_submissions WHERE student_id = ?)',
    [$userId]
);
$notifCount = unread_notifications();

// Recent projects (arrow function via array_slice)
$recentProjects = db_all(
    'SELECT p.*, s.name AS subject_name
     FROM projects p
     LEFT JOIN subjects s ON s.id = p.subject_id
     WHERE p.user_id = ?
     ORDER BY p.created_at DESC LIMIT 4',
    [$userId]
);

// Upcoming deadlines (next 7 days)
$deadlines = db_all(
    'SELECT a.title, a.deadline, a.id, u.full_name AS teacher_name
     FROM assignments a
     JOIN users u ON u.id = a.teacher_id
     WHERE a.is_active = 1
     AND a.deadline BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY)
     AND a.id NOT IN (SELECT assignment_id FROM assignment_submissions WHERE student_id = ?)
     ORDER BY a.deadline ASC LIMIT 3',
    [$userId]
);

// Avatar
$avatarPath = db_value('SELECT avatar_path FROM student_profiles WHERE user_id = ?', [$userId]);
$avatar     = $avatarPath ?: 'https://ui-avatars.com/api/?name=' . urlencode(currentUserName()) . '&background=e50914&color=fff&size=200';

// Announcement
$announcement = get_setting('site_announcement');

// Данные для графика «оценки по неделям»
$gradeSeries = db_all(
    "SELECT DATE_FORMAT(submitted_at, '%Y-%u') AS yw,
            ROUND(AVG(CAST(grade AS UNSIGNED)), 1) AS avg_grade,
            COUNT(*) AS cnt
     FROM assignment_submissions
     WHERE student_id = ? AND grade IS NOT NULL AND grade REGEXP '^[0-9]+$'
     GROUP BY yw
     ORDER BY yw DESC LIMIT 8",
    [$userId],
);
$gradeSeries = array_reverse($gradeSeries);

// Quote of the day (deterministic by day)
$quotes = [
    'Каждый эксперт когда-то был начинающим.',
    'Код — это поэзия. Напиши что-нибудь красивое.',
    'Лучший способ предсказать будущее — создать его.',
    'Учись. Ошибайся. Улучшай. Повторяй.',
    'Великие программисты не рождаются — они компилируются.',
    'Сегодня сложно, завтра — опыт.',
    'Не сдавайся. Ещё один баг — и всё заработает.',
];
$todayQuote = $quotes[(int) date('z') % count($quotes)];

const PAGE_TITLE = 'Мой кабинет';
include 'includes/header.php';
?>

<?php if ($announcement && !isset($_COOKIE['hide_announcement'])): ?>
    <div class="msg info" id="site-announcement" style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; gap: 16px;">
        <div style="flex: 1;"><?= htmlspecialchars_decode($announcement) ?></div>
        <button onclick="document.cookie='hide_announcement=1; max-age=2592000; path=/'; document.getElementById('site-announcement').style.display='none';" class="btn btn-sm btn-ghost" style="flex-shrink: 0; font-size: 16px; padding: 4px 12px;" title="Больше не показывать">✕</button>
    </div>
<?php endif; ?>

<!-- ─── Hero ────────────────────────────────────────────────────────────── -->
<div class="dashboard-hero">
    <img src="<?= e((string) $avatar) ?>" class="avatar-xl" alt="Аватар">

    <div style="flex: 1; min-width: 0;">
        <p class="text-muted" style="font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 4px;">
            <?= $role->badge() ?> АУБ-1-24 &middot; МФТИТ ОшГУ
        </p>
        <h1 style="font-size: 32px; font-weight: 800; margin-bottom: 12px;">
            <?= e(currentUserName()) ?>
        </h1>
        <p class="text-muted" style="font-size: 14px; font-style: italic; margin-bottom: 16px;">
            &laquo;<?= e($todayQuote) ?>&raquo;
        </p>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="profile.php"                  class="btn btn-sm">✏️ Изменить профиль</a>
            <a href="student.php?id=<?= $userId ?>" class="btn btn-sm btn-secondary">👁 Мой профиль</a>
        </div>
    </div>
</div>

<!-- ─── Stats ───────────────────────────────────────────────────────────── -->
<div class="grid-4" style="margin-bottom: 40px;">
    <div class="stat-card" style="border-bottom: 4px solid var(--primary);">
        <div class="stat-value" style="color: var(--primary);"><?= $projectCount ?></div>
        <div class="stat-label">Проектов</div>
    </div>
    <div class="stat-card" style="border-bottom: 4px solid var(--success);">
        <div class="stat-value" style="color: var(--success);"><?= $gradedCount ?></div>
        <div class="stat-label">Оценено</div>
    </div>
    <div class="stat-card" style="border-bottom: 4px solid var(--warning);">
        <div class="stat-value" style="color: var(--warning);"><?= $pendingAssignments ?></div>
        <div class="stat-label">Заданий</div>
    </div>
    <div class="stat-card" style="border-bottom: 4px solid var(--purple);">
        <div class="stat-value" style="color: var(--purple);"><?= $notifCount ?></div>
        <div class="stat-label">Уведомлений</div>
    </div>
</div>

<!-- ─── Upcoming deadlines ──────────────────────────────────────────────── -->
<?php if ($deadlines !== []): ?>
<div class="section-header">
    <h2 class="section-title">⏰ Дедлайны на этой неделе</h2>
    <a href="assignments.php" class="btn btn-sm btn-ghost">Все задания →</a>
</div>
<div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 40px;">
    <?php foreach ($deadlines as $dl):
        $hoursLeft  = (strtotime((string) $dl['deadline']) - time()) / 3600;
        $isUrgent   = $hoursLeft < 24;
    ?>
        <a href="assignments.php"
           class="card card-flat"
           style="display: flex; justify-content: space-between; align-items: center; padding: 20px 24px; gap: 16px; border-left: 4px solid <?= $isUrgent ? 'var(--error)' : 'var(--warning)' ?>; text-decoration: none; color: inherit;">
            <div>
                <div style="font-weight: 700; font-size: 16px; margin-bottom: 4px;"><?= e($dl['title']) ?></div>
                <div class="text-muted" style="font-size: 13px;">👩‍🏫 <?= e($dl['teacher_name']) ?></div>
            </div>
            <span class="badge <?= $isUrgent ? 'badge-error' : 'badge-warn' ?>">
                📅 <?= date('d.m H:i', strtotime((string) $dl['deadline'])) ?>
            </span>
        </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($gradeSeries) && count($gradeSeries) >= 2): ?>
<div class="card" style="margin-bottom: 32px; padding: 24px;">
    <div class="section-header" style="margin-bottom: 16px;">
        <h2 class="section-title" style="font-size: 20px;">📈 Ваши оценки по неделям</h2>
        <span class="text-muted" style="font-size: 12px;">за последние <?= count($gradeSeries) ?> нед.</span>
    </div>
    <div style="position: relative; height: 220px;">
        <canvas id="gradeChart"></canvas>
    </div>
</div>
<?php endif; ?>

<div class="grid-2" style="align-items: start; gap: 40px; margin-bottom: 40px;">
    <!-- ─── Services ────────────────────────────────────────────────────────── -->
    <div>
        <div class="section-header">
            <h2 class="section-title"><i class="fi fi-rr-apps"></i> <?= __('dashboard_services') ?></h2>
        </div>
        <div class="grid-auto" style="grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));">
            <?php
            $services = [
                ['bilim_arena.php',    '<i class="fi fi-rr-gamepad"></i>', 'Билим Арена',     __('bilim_arena_desc')],
                ['startup_checker.php','<i class="fi fi-rr-search-alt"></i>', 'Startup Checker',  __('startup_checker_desc')],
                ['projects.php',       '<i class="fi fi-rr-folder"></i>', __('projects'),      __('projects_desc')],
                ['assignments.php',    '<i class="fi fi-rr-clipboard-list"></i>', __('assignments'),   __('assignments_desc')],
                ['leaderboard.php',    '<i class="fi fi-rr-trophy"></i>', __('leaderboard'),   __('leaderboard_desc')],
                ['deutsch.php',        '<i class="fi fi-rr-language"></i>', 'DeutschBlitz',    __('deutsch_desc')],
                ['help_board.php',     '<i class="fi fi-rr-hands-helping"></i>', __('help_board'), __('help_board_desc')],
                ['premium.php',        '<i class="fi fi-rr-star" style="color:var(--primary);"></i>', 'Premium & ИИ', __('premium_desc')],
                ['tools.php',          '<i class="fi fi-rr-settings-sliders"></i>', __('tools'),   __('tools_desc')],
            ];
            foreach ($services as [$href, $icon, $title, $desc]):
            ?>
                <a href="<?= $href ?>" class="service-tile" style="padding: 20px;">
                    <div class="service-icon" style="font-size: 32px;"><?= $icon ?></div>
                    <h3 style="font-size: 15px; margin: 0;"><?= $title ?></h3>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ─── Recent projects ──────────────────────────────────────────────────── -->
    <div>
        <?php if ($recentProjects !== []): ?>
            <div class="section-header">
                <h2 class="section-title"><i class="fi fi-rr-folder"></i> <?= __('recent_projects') ?></h2>
                <div style="display: flex; gap: 8px;">
                    <a href="add_project.php" class="btn btn-sm">+ <?= __('upload') ?></a>
                    <a href="projects.php"       class="btn btn-sm btn-ghost"><?= __('all') ?></a>
                </div>
            </div>
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <?php foreach ($recentProjects as $proj): ?>
                    <a href="project_view.php?id=<?= (int) $proj['id'] ?>" class="card" style="text-decoration: none; color: inherit;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                            <span class="text-muted" style="font-size: 13px;">📚 <?= e((string) ($proj['subject_name'] ?? 'Проект')) ?></span>
                            <?= project_status_badge($proj['status']) ?>
                        </div>
                        <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 8px;"><?= e($proj['title']) ?></h3>
                        <?php if ($proj['grade']): ?>
                            <p style="color: #f59e0b; font-weight: 700;">⭐ <?= e($proj['grade']) ?></p>
                        <?php endif; ?>
                        <p class="text-muted" style="font-size: 13px; margin-top: auto; padding-top: 12px;"><?= time_ago($proj['created_at']) ?></p>
                    </a>
                <?php endforeach; ?>

                <a href="add_project.php"
                   class="card"
                   style="display: flex; align-items: center; justify-content: center; text-decoration: none;
                          border: 2px dashed var(--border-dark); min-height: 100px; flex-direction: column; gap: 8px; color: var(--text-muted);">
                    <span style="font-size: 32px; line-height: 1;">+</span>
                    <span style="font-weight: 600;">Новый проект</span>
                </a>
            </div>
        <?php else: ?>
            <div class="section-header">
                <h2 class="section-title"><i class="fi fi-rr-folder"></i> <?= __('recent_projects') ?></h2>
            </div>
            <a href="add_project.php"
               class="card"
               style="display: flex; align-items: center; justify-content: center; text-decoration: none;
                      border: 2px dashed var(--border-dark); min-height: 150px; flex-direction: column; gap: 8px; color: var(--text-muted);">
                <span style="font-size: 32px; line-height: 1;">+</span>
                <span style="font-weight: 600;">Загрузить первый проект</span>
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($gradeSeries) && count($gradeSeries) >= 2): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
<script>
window.addEventListener('load', function () {
    if (!window.Chart) return;
    var ctx = document.getElementById('gradeChart');
    if (!ctx) return;

    var labels = <?= json_encode(array_map(fn($r) => $r['yw'], $gradeSeries), JSON_UNESCAPED_UNICODE) ?>;
    var grades = <?= json_encode(array_map(fn($r) => (float) $r['avg_grade'], $gradeSeries)) ?>;

    var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    var textColor = isDark ? '#cbd5e1' : '#475569';

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Средняя оценка',
                data: grades,
                borderColor: '#e50914',
                backgroundColor: 'rgba(229, 9, 20, 0.08)',
                pointBackgroundColor: '#e50914',
                pointBorderColor: '#fff',
                pointRadius: 5,
                pointHoverRadius: 7,
                borderWidth: 3,
                tension: 0.35,
                fill: true,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, max: 100, ticks: { color: textColor }, grid: { color: 'rgba(148,163,184,0.1)' } },
                x: { ticks: { color: textColor }, grid: { display: false } },
            },
        },
    });
});
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
