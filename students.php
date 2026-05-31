<?php
require_once 'bootstrap.php';

$pdo    = db();
$search = trim($_GET['search'] ?? '');
$sort   = $_GET['sort'] ?? 'name';

// ── Пагинация
$perPage = 24;
$page    = max(1, (int) ($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

// ── Условие WHERE
$where  = "u.role = 'student'";
$params = [];
if ($search !== '') {
    // Регистронезависимый поиск
    $where .= " AND LOWER(u.full_name) LIKE LOWER(?)";
    $params[] = "%" . $search . "%";
}

// ── Сначала считаем общее число (без LIMIT/OFFSET)
$totalStudents = (int) db_value(
    "SELECT COUNT(*) FROM users u WHERE $where",
    $params,
);
$totalPages = max(1, (int) ceil($totalStudents / $perPage));
if ($page > $totalPages) {
    $page   = $totalPages;
    $offset = ($page - 1) * $perPage;
}

// ── ORDER BY
$orderBy = match ($sort) {
    'likes'    => 'like_count DESC, u.full_name ASC',
    'projects' => 'project_count DESC, u.full_name ASC',
    'online'   => 'u.last_seen DESC, u.full_name ASC',
    default    => 'u.full_name ASC',
};

$sql = "SELECT u.id, u.full_name, u.role, u.last_seen,
               sp.skills, sp.avatar_path, sp.is_email_public, sp.specialty,
               (SELECT COUNT(*) FROM student_likes sl WHERE sl.to_user_id = u.id) AS like_count,
               (SELECT COUNT(*) FROM projects p WHERE p.user_id = u.id AND p.is_public = 1 AND p.status != 'draft') AS project_count
        FROM users u
        LEFT JOIN student_profiles sp ON u.id = sp.user_id
        WHERE $where
        ORDER BY $orderBy
        LIMIT $perPage OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Счётчик «онлайн» — отдельным быстрым запросом (по всей таблице)
$onlineCount = (int) db_value(
    "SELECT COUNT(*) FROM users
     WHERE role = 'student' AND last_seen >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)",
);

include 'includes/header.php';
?>

<style>
.students-toolbar {
    display: flex;
    gap: 16px;
    align-items: center;
    flex-wrap: wrap;
    margin-bottom: 40px;
}
.students-toolbar form {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    flex: 1;
}
.students-toolbar input[type=text] {
    flex: 1;
    min-width: 200px;
}
.sort-tabs {
    display: flex;
    gap: 4px;
    background: var(--surface-2);
    border-radius: 14px;
    padding: 4px;
}
.sort-tab {
    padding: 10px 20px;
    border-radius: 10px;
    border: none;
    background: transparent;
    font-size: 13px;
    font-weight: 700;
    color: var(--text-muted);
    cursor: pointer;
    text-decoration: none;
    transition: var(--t);
    white-space: nowrap;
}
.sort-tab.active, .sort-tab:hover {
    background: var(--surface);
    color: var(--text);
    box-shadow: var(--shadow-sm);
}
.student-card-v2 {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 24px;
    padding: 32px 24px;
    text-align: center;
    transition: var(--t);
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
    position: relative;
    box-shadow: var(--shadow-sm);
}
.student-card-v2:hover {
    transform: translateY(-8px);
    box-shadow: var(--shadow-lg);
    border-color: var(--primary);
}
.sc-avatar {
    width: 100px;
    height: 100px;
    border-radius: 28px;
    object-fit: cover;
    border: 4px solid var(--surface);
    box-shadow: var(--shadow-md);
}
.sc-online {
    position: absolute;
    top: 20px;
    right: 20px;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    border: 3px solid var(--surface);
    z-index: 2;
}
.sc-online.on  { background: var(--success); box-shadow: 0 0 0 4px rgba(16,185,129,0.1); }
.sc-online.off { background: var(--text-light); }
.sc-name { font-size: 17px; font-weight: 800; color: var(--text); letter-spacing: -0.02em; }
.sc-specialty { font-size: 12px; color: var(--text-muted); font-weight: 600; }
.sc-stats {
    display: flex;
    gap: 20px;
    justify-content: center;
    margin: 8px 0;
}
.sc-stat { text-align: center; }
.sc-stat-n { font-size: 20px; font-weight: 800; color: var(--primary); line-height: 1; }
.sc-stat-l { font-size: 11px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; margin-top: 4px; }
.sc-skills {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    justify-content: center;
}
.sc-skill {
    background: var(--primary-light);
    color: var(--primary);
    padding: 4px 12px;
    border-radius: 100px;
    font-size: 11px;
    font-weight: 700;
}
</style>

<!-- Stats header -->
<div class="section-header" style="margin-bottom:24px;">
    <div>
        <h2 class="section-title"><i class="fi fi-rr-users-alt"></i> <?= __('students_title') ?></h2>
        <p style="color:var(--text-muted);margin-top:6px;">
            <?= __('total') ?> <strong><?= $totalStudents ?></strong> <?= __('students_count') ?>
            <?php if ($onlineCount > 0): ?>
                · <span style="color:#10b981;font-weight:600;">🟢 <?= $onlineCount ?> <?= __('online') ?></span>
            <?php endif; ?>
        </p>
    </div>
</div>

<!-- Toolbar -->
<div class="students-toolbar">
    <form method="GET" action="students.php">
        <input type="hidden" name="sort" value="<?= e($sort) ?>">
        <input type="text" name="search" placeholder="🔍 <?= __('search_placeholder') ?>" value="<?= e($search) ?>">
        <button type="submit" class="btn btn-small"><?= __('find') ?></button>
        <?php if ($search): ?>
            <a href="students.php?sort=<?= e($sort) ?>" class="btn btn-small btn-outline">✕ <?= __('reset') ?></a>
        <?php endif; ?>
    </form>
    <div class="sort-tabs">
        <a href="students.php?sort=name<?= $search ? '&search='.urlencode($search) : '' ?>" class="sort-tab <?= $sort==='name'?'active':'' ?>"><?= __('sort_az') ?></a>
        <a href="students.php?sort=likes<?= $search ? '&search='.urlencode($search) : '' ?>" class="sort-tab <?= $sort==='likes'?'active':'' ?>">❤️ <?= __('sort_top') ?></a>
        <a href="students.php?sort=projects<?= $search ? '&search='.urlencode($search) : '' ?>" class="sort-tab <?= $sort==='projects'?'active':'' ?>">📁 <?= __('sort_active') ?></a>
        <a href="students.php?sort=online<?= $search ? '&search='.urlencode($search) : '' ?>" class="sort-tab <?= $sort==='online'?'active':'' ?>">🟢 <?= __('sort_online') ?></a>
    </div>
</div>

<!-- Cards Grid -->
<?php if (empty($students)): ?>
    <div class="glass-panel" style="text-align:center;padding:60px 40px;">
        <div style="font-size:64px;margin-bottom:16px;">🔍</div>
        <h3 style="font-weight:700;margin-bottom:8px;"><?= __('nothing_found') ?></h3>
        <p style="color:var(--text-muted);"><?= __('try_change_search') ?></p>
    </div>
<?php else: ?>
    <div class="cards-grid" style="grid-template-columns:repeat(auto-fill,minmax(240px,1fr));margin-bottom:40px;">
        <?php foreach ($students as $i => $s):
            $avatar   = $s['avatar_path'] ?: 'https://ui-avatars.com/api/?name='.urlencode($s['full_name']).'&background=e50914&color=fff&size=200';
            $isOnline = !empty($s['last_seen']) && (time() - strtotime($s['last_seen'])) < 300;
        ?>
        <div class="student-card-v2">
            <!-- Rank badge (top 3 by likes) -->
            <?php if ($sort === 'likes' && $i < 3 && (int)$s['like_count'] > 0): ?>
                <div style="position:absolute;top:14px;left:14px;font-size:20px;"><?= ['🥇','🥈','🥉'][$i] ?></div>
            <?php endif; ?>

            <span class="sc-online <?= $isOnline ? 'on' : 'off' ?>" title="<?= $isOnline ? 'Онлайн' : 'Не в сети' ?>"></span>

            <img src="<?= e($avatar) ?>" class="sc-avatar" alt="<?= e($s['full_name']) ?>">

            <div class="sc-name"><?= e($s['full_name']) ?></div>

            <?php if (!empty($s['specialty'])): ?>
                <div class="sc-specialty">💼 <?= e($s['specialty']) ?></div>
            <?php else: ?>
                <div class="sc-specialty">АУБ-1-24 · МФТИТ ОшГУ</div>
            <?php endif; ?>

            <div class="sc-stats">
                <div class="sc-stat">
                    <div class="sc-stat-n"><?= (int)$s['project_count'] ?></div>
                    <div class="sc-stat-l"><?= __('projects_count_label') ?></div>
                </div>
                <div class="sc-stat">
                    <div class="sc-stat-n" style="color:#f59e0b;"><?= (int)$s['like_count'] ?></div>
                    <div class="sc-stat-l"><?= __('likes_count_label') ?></div>
                </div>
            </div>

            <?php if (!empty($s['skills'])): ?>
                <div class="sc-skills">
                    <?php foreach (array_slice(explode(',', $s['skills']), 0, 3) as $skill): ?>
                        <span class="sc-skill"><?= e(trim($skill)) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div style="margin-top: auto; width: 100%; display: flex; gap: 8px; padding-top: 12px;">
                <a href="student.php?id=<?= $s['id'] ?>" class="btn btn-outline btn-small" style="flex: 1; justify-content: center; padding: 0; display: flex; align-items: center;"><?= __('open_profile') ?></a>
                <?php if ($s['id'] != currentUserId()): ?>
                    <a href="messenger.php?id=<?= $s['id'] ?>" class="btn btn-small" style="flex: 1; justify-content: center; padding: 0; display: flex; align-items: center;"><i class="fi fi-rr-envelope" style="margin-right: 6px;"></i> Написать</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php // ─── Пагинация ────────────────────────────────────────────────────── ?>
    <?php if ($totalPages > 1):
        $buildUrl = static fn(int $p): string =>
            'students.php?' . http_build_query(array_filter([
                'page'   => $p > 1 ? $p : null,
                'search' => $search !== '' ? $search : null,
                'sort'   => $sort !== 'name' ? $sort : null,
            ]));
        $prev = max(1, $page - 1);
        $next = min($totalPages, $page + 1);
    ?>
        <nav class="pagination" aria-label="Постраничная навигация">
            <?php if ($page > 1): ?>
                <a href="<?= e($buildUrl($prev)) ?>" rel="prev">← Назад</a>
            <?php else: ?>
                <span class="disabled">← Назад</span>
            <?php endif; ?>

            <?php
            // Показываем максимум 7 цифр вокруг текущей
            $start = max(1, $page - 3);
            $end   = min($totalPages, $page + 3);
            if ($start > 1) echo '<a href="' . e($buildUrl(1)) . '">1</a>';
            if ($start > 2) echo '<span class="disabled">…</span>';
            for ($i = $start; $i <= $end; $i++):
                if ($i === $page): ?>
                    <span class="current" aria-current="page"><?= $i ?></span>
                <?php else: ?>
                    <a href="<?= e($buildUrl($i)) ?>"><?= $i ?></a>
                <?php endif;
            endfor;
            if ($end < $totalPages - 1) echo '<span class="disabled">…</span>';
            if ($end < $totalPages)     echo '<a href="' . e($buildUrl($totalPages)) . '">' . $totalPages . '</a>';
            ?>

            <?php if ($page < $totalPages): ?>
                <a href="<?= e($buildUrl($next)) ?>" rel="next">Вперёд →</a>
            <?php else: ?>
                <span class="disabled">Вперёд →</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
