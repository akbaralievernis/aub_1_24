<?php
require_once 'bootstrap.php';
include 'includes/header.php';

$pdo = db();

// Last active students (защищаем от пустой БД при первом запуске)
$online = [];
try {
    $online = $pdo->query(
        "SELECT u.id, u.full_name, sp.avatar_path
         FROM users u
         LEFT JOIN student_profiles sp ON sp.user_id = u.id
         WHERE u.role = 'student' AND u.last_seen > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
         ORDER BY u.last_seen DESC LIMIT 5"
    )->fetchAll();
} catch (\Throwable) { /* таблицы могут быть ещё не созданы */ }

// Stats
$stats = ['students' => 0, 'projects' => 0, 'assignments' => 0];
try {
    $stats['students']    = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
    $stats['projects']    = (int) $pdo->query("SELECT COUNT(*) FROM projects WHERE is_public=1 AND status!='draft'")->fetchColumn();
    $stats['assignments'] = (int) $pdo->query("SELECT COUNT(*) FROM assignments WHERE is_active=1")->fetchColumn();
} catch (\Throwable) { /* fallback в нули */ }
?>

<style>
@media (max-width: 768px) {
    .dashboard-hero { 
        flex-direction: column !important; 
        padding: 40px 20px !important; 
        min-height: auto !important;
        text-align: center;
    }
    .dashboard-hero h1 { font-size: 36px !important; }
    .dashboard-hero .muted { font-size: 16px !important; margin: 0 auto 30px auto !important; }
    .dashboard-hero div[style*="display: flex"] { justify-content: center; }
    .dashboard-hero div[style*="flex: 0 0 300px"] { flex: 1 !important; width: 100%; margin-top: 40px; }
    .join-block { padding: 40px 20px !important; border-radius: 24px !important; }
}
</style>

<div class="dashboard-hero landing-hero">
    <div style="flex:1;">
        <span class="badge badge-error" style="margin-bottom: 24px; text-transform: uppercase; letter-spacing: 1px;">МФТИТ ОшГУ · OkuSpace</span>
        <h1 style="font-size: clamp(40px, 8vw, 72px); line-height: 1.05; margin-bottom: 24px; letter-spacing: -0.04em; color: var(--text);">
            Добро пожаловать в<br>
            <span style="background: linear-gradient(135deg, var(--primary), #ff4d4d); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                OkuSpace
            </span>
        </h1>
        <p class="text-muted" style="font-size: clamp(16px, 3vw, 20px); max-width: 600px; margin-bottom: 40px; line-height: 1.6;">
            <?= __('hero_subtitle') ?? 'Всё для учёбы в одном месте — задания, проекты, Билим Арена и Startup Checker. Учись, твори, побеждай вместе с нами!' ?>
        </p>
        
        <div style="display: flex; gap: 16px; flex-wrap: wrap; align-items: center; justify-content: flex-start;">
            <?php if (!isLoggedIn()): ?>
                <a href="login.php" class="btn btn-lg"><?= __('login_btn') ?? 'Войти в систему' ?></a>
                <a href="register.php" class="btn btn-lg btn-secondary"><?= __('register_btn') ?? 'Регистрация' ?></a>
            <?php else: ?>
                <a href="dashboard.php" class="btn btn-lg"><?= __('my_cabinet') ?? 'Мой кабинет' ?></a>
                <a href="projects.php" class="btn btn-lg btn-secondary"><?= __('view_projects') ?? 'Смотреть проекты' ?></a>
            <?php endif; ?>
        </div>
    </div>
    
    <div style="flex: 0 0 320px; display: flex; flex-direction: column; gap: 24px;">
        <div class="stat-card" style="border-left: 6px solid var(--primary);">
            <div class="stat-value"><?= number_format($stats['students']) ?></div>
            <div class="stat-label"><?= __('students_in_group') ?? 'Студентов в группе' ?></div>
        </div>
        <div class="stat-card" style="border-left: 6px solid var(--accent);">
            <div class="stat-value"><?= number_format($stats['projects']) ?></div>
            <div class="stat-label"><?= __('uploaded_projects') ?? 'Загруженных работ' ?></div>
        </div>
    </div>
</div>

<div class="section-header" style="margin-bottom: 30px; text-align: center;">
    <h2 class="section-title"><i class="fi fi-rr-bolt"></i> <?= __('our_services') ?></h2>
</div>

<div class="cards-grid" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));">
    <a href="bilim_arena.php" class="service-tile" style="text-decoration: none;">
        <div class="service-icon"><i class="fi fi-rr-rocket"></i></div>
        <h3><?= __('bilim_arena') ?></h3>
        <p class="muted"><?= __('bilim_arena_desc') ?></p>
    </a>
    <a href="startup_checker.php" class="service-tile" style="text-decoration: none;">
        <div class="service-icon"><i class="fi fi-rr-internship"></i></div>
        <h3><?= __('startup_checker') ?></h3>
        <p class="muted"><?= __('startup_checker_desc') ?></p>
    </a>
    <a href="gallery.php" class="service-tile" style="text-decoration: none;">
        <div class="service-icon"><i class="fi fi-rr-picture"></i></div>
        <h3><?= __('gallery') ?></h3>
        <p class="muted"><?= __('gallery_desc') ?></p>
    </a>
    <a href="deutsch.php" class="service-tile" style="text-decoration: none;">
        <div class="service-icon"><i class="fi fi-rr-language"></i></div>
        <h3><?= __('german_course') ?></h3>
        <p class="muted"><?= __('deutsch_desc') ?></p>
    </a>
    <a href="videos.php" class="service-tile" style="text-decoration: none;">
        <div class="service-icon"><i class="fi fi-rr-play-alt" style="color:var(--primary);"></i></div>
        <h3>Blitz Cinema</h3>
        <p class="muted">Интерактивное обучение по видео с умными субтитрами.</p>
    </a>
    <a href="help_board.php" class="service-tile" style="text-decoration: none;">
        <div class="service-icon"><i class="fi fi-rr-hand-holding-heart"></i></div>
        <h3><?= __('help_board') ?></h3>
        <p class="muted"><?= __('help_board_desc') ?></p>
    </a>
    <a href="premium.php" class="service-tile" style="text-decoration: none;">
        <div class="service-icon"><i class="fi fi-rr-star" style="color:var(--primary);"></i></div>
        <h3>Premium ИИ</h3>
        <p class="muted"><?= __('premium_desc') ?></p>
    </a>
</div>

<div class="join-block" style="margin: 80px 0; padding: 60px; background: var(--glass-bg); border-radius: 40px; border: 1px solid var(--glass-border); text-align: center;">
    <h2 style="font-size: 32px; margin-bottom: 20px;"><?= __('join_community') ?></h2>
    <p class="muted" style="max-width: 600px; margin: 0 auto 30px auto;"><?= __('join_community_desc') ?></p>
    <a href="register.php" class="btn"><?= __('create_account') ?></a>
</div>

<?php include 'includes/footer.php'; ?>
