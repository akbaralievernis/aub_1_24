<?php
declare(strict_types=1);
require_once 'bootstrap.php';
include 'includes/header.php';

// Load settings from DB
$allSettings = db_all('SELECT setting_key, setting_value FROM portal_settings');
$cfg = array_column($allSettings, 'setting_value', 'setting_key');

// Load subjects from DB
$subjects = db_all('SELECT s.*, u.full_name AS teacher_name FROM subjects s LEFT JOIN users u ON u.id = s.teacher_id ORDER BY s.id');

// Load schedule from DB
$scheduleJson = $cfg['group_schedule'] ?? '';
$schedule = $scheduleJson !== '' ? (json_decode($scheduleJson, true) ?: []) : [];

// Default values for group info
$groupName = $cfg['group_name'] ?? 'АУБ-1-24';
$curator = $cfg['group_curator'] ?? 'Не назначен';
$headman = $cfg['group_head'] ?? 'Не назначен';
$faculty = $cfg['group_faculty'] ?? 'МФТИТ ОшГУ';
$specialty = $cfg['group_specialty'] ?? 'Автоматизация управления бизнесом';
$yearStart = $cfg['group_year'] ?? '2024';
$studyForm = $cfg['group_study_form'] ?? 'Очная, дневная';
$course = $cfg['group_course'] ?? '2';
$yearsRange = $cfg['group_years_range'] ?? '2024–2028';
$description = $cfg['group_description'] ?? 'Группа ' . $groupName . ' — молодое сообщество студентов, изучающих автоматизацию управления бизнесом и современные информационные технологии.';

// Goals
$goalTech = $cfg['group_goal_tech'] ?? 'Освоение современных технологий программирования и автоматизации';
$goalProject = $cfg['group_goal_project'] ?? 'Работа над инновационными стартап-проектами и исследованиями';
$goalCareer = $cfg['group_goal_career'] ?? 'Подготовка к профессиональной деятельности и трудоустройству';

?>

<style>
.group-hero {
    background: linear-gradient(135deg, #0b1020 0%, #1a1040 60%, #0b1020 100%);
    border-radius: 28px;
    padding: 56px 48px;
    margin-bottom: 40px;
    color: white;
    position: relative;
    overflow: hidden;
}
.group-hero::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at 20% 50%, rgba(229,9,20,0.2), transparent 40%),
                radial-gradient(circle at 80% 30%, rgba(139,92,246,0.15), transparent 40%);
}
.group-hero-content { position: relative; z-index: 1; }
.group-hero h1 {
    font-size: 52px;
    font-weight: 900;
    background: linear-gradient(135deg, #fff, #ffaab5);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 12px;
    line-height: 1.1;
}
.group-meta-row {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 32px;
}
.group-meta-chip {
    background: rgba(255,255,255,0.12);
    border: 1px solid rgba(255,255,255,0.2);
    color: white;
    padding: 6px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
}
.group-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 16px;
    margin-bottom: 40px;
}
.group-info-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 24px;
    display: flex;
    gap: 16px;
    align-items: flex-start;
    transition: all 0.3s;
    box-shadow: var(--shadow-sm);
}
.group-info-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-md); }
.gi-icon {
    width: 48px; height: 48px;
    border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 22px; flex-shrink: 0;
}
.gi-label { font-size: 12px; color: var(--text-muted); font-weight: 500; margin-bottom: 4px; }
.gi-value { font-size: 16px; font-weight: 700; }

.schedule-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 20px;
    margin-bottom: 40px;
}
.day-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 20px;
    overflow: hidden;
    box-shadow: var(--shadow-sm);
}
.day-header {
    padding: 14px 20px;
    font-weight: 800;
    font-size: 15px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.day-lessons {
    padding: 4px 0 12px;
}
.day-lesson {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 20px;
    transition: background 0.15s;
}
.day-lesson:hover { background: var(--surface-2); }
.lesson-time {
    font-size: 12px;
    color: var(--text-muted);
    font-weight: 600;
    min-width: 80px;
}
.lesson-name {
    font-size: 14px;
    font-weight: 600;
    flex: 1;
}
.lesson-room {
    font-size: 12px;
    color: var(--text-muted);
    background: var(--surface-2);
    border: 1px solid var(--border);
    padding: 2px 8px;
    border-radius: 8px;
}
.subject-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 28px 24px;
    transition: all 0.3s;
    border-left: 4px solid transparent;
    box-shadow: var(--shadow-sm);
}
.subject-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--shadow-md);
    border-left-color: var(--primary);
}
</style>

<!-- Hero -->
<div class="group-hero">
    <div class="group-hero-content">
        <div style="font-size:13px;color:rgba(255,255,255,0.6);font-weight:600;margin-bottom:8px;letter-spacing:1px;">МФТИТ ОшГУ · КЫРГЫЗСТАН</div>
        <h1><?= e($groupName) ?></h1>
        <p style="color:rgba(255,255,255,0.7);font-size:17px;max-width:600px;margin-bottom:28px;line-height:1.7;">
            <?= e($description) ?>
        </p>
        <div class="group-meta-row">
            <span class="group-meta-chip"><i class="fi fi-rr-graduation-cap"></i> <?= __('course') ?? 'Курс' ?>: <?= e($course) ?></span>
            <span class="group-meta-chip"><i class="fi fi-rr-chalkboard-user"></i> <?= __('curator_label') ?>: <?= e($curator) ?></span>
            <span class="group-meta-chip"><i class="fi fi-rr-calendar"></i> <?= e($yearsRange) ?></span>
        </div>
        <a href="students.php" class="btn btn-outline" style="border-color:rgba(255,255,255,0.3);color:white;"><i class="fi fi-rr-users"></i> <?= __('students') ?></a>
    </div>
</div>

<!-- Group info cards -->
<div class="section-header"><h2 class="section-title"><i class="fi fi-rr-info"></i> <?= __('group_info') ?></h2></div>
<div class="group-info-grid">
    <div class="group-info-card">
        <div class="gi-icon" style="background:rgba(229,9,20,0.1);color:var(--primary);"><i class="fi fi-rr-chalkboard-user"></i></div>
        <div>
            <div class="gi-label"><?= __('curator_label') ?></div>
            <div class="gi-value"><?= e($curator) ?></div>
        </div>
    </div>
    <div class="group-info-card">
        <div class="gi-icon" style="background:rgba(245,158,11,0.1);color:#f59e0b;"><i class="fi fi-rr-star"></i></div>
        <div>
            <div class="gi-label"><?= __('headman_label') ?></div>
            <div class="gi-value"><?= e($headman) ?></div>
        </div>
    </div>
    <div class="group-info-card">
        <div class="gi-icon" style="background:rgba(16,185,129,0.1);color:#10b981;"><i class="fi fi-rr-bank"></i></div>
        <div>
            <div class="gi-label"><?= __('faculty_label') ?></div>
            <div class="gi-value"><?= e($faculty) ?></div>
        </div>
    </div>
    <div class="group-info-card">
        <div class="gi-icon" style="background:rgba(59,130,246,0.1);color:#3b82f6;"><i class="fi fi-rr-book-alt"></i></div>
        <div>
            <div class="gi-label"><?= __('specialty_label') ?></div>
            <div class="gi-value"><?= e($specialty) ?></div>
        </div>
    </div>
    <div class="group-info-card">
        <div class="gi-icon" style="background:rgba(139,92,246,0.1);color:#8b5cf6;"><i class="fi fi-rr-calendar-check"></i></div>
        <div>
            <div class="gi-label"><?= __('admission_year_label') ?></div>
            <div class="gi-value"><?= e($yearStart) ?></div>
        </div>
    </div>
    <div class="group-info-card">
        <div class="gi-icon" style="background:rgba(236,72,153,0.1);color:#ec4899;"><i class="fi fi-rr-graduation-cap"></i></div>
        <div>
            <div class="gi-label"><?= __('study_form_label') ?></div>
            <div class="gi-value"><?= e($studyForm) ?></div>
        </div>
    </div>
</div>

<!-- Schedule -->
<?php if (!empty($schedule)): ?>
<div class="section-header"><h2 class="section-title"><i class="fi fi-rr-calendar"></i> <?= __('schedule_title') ?></h2></div>
<div class="schedule-grid">
    <?php
    $dayNames = ['Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота'];
    $colors = [
        'rgba(229,9,20,0.08)', 'rgba(59,130,246,0.08)', 'rgba(16,185,129,0.08)',
        'rgba(245,158,11,0.08)', 'rgba(139,92,246,0.08)', 'rgba(236,72,153,0.08)'
    ];
    $todayName = match((int)date('N')) {
        1 => 'Понедельник',
        2 => 'Вторник',
        3 => 'Среда',
        4 => 'Четверг',
        5 => 'Пятница',
        6 => 'Суббота',
        default => ''
    };

    foreach ($dayNames as $idx => $day):
        if (empty($schedule[$day])) continue;
        $isToday = ($day === $todayName);
    ?>
    <div class="day-card" style="<?= $isToday ? 'border:2px solid var(--primary);' : '' ?>">
        <div class="day-header" style="background:<?= $colors[$idx] ?>;">
            <i class="fi fi-rr-calendar-day"></i> <?= $day ?>
            <?php if ($isToday): ?>
                <span style="background:var(--primary);color:white;font-size:10px;padding:2px 8px;border-radius:10px;margin-left:auto;"><?= __('today') ?></span>
            <?php endif; ?>
        </div>
        <div class="day-lessons">
            <?php foreach ($schedule[$day] as $lesson): ?>
            <div class="day-lesson">
                <span class="lesson-time"><i class="fi fi-rr-clock"></i> <?= e($lesson[0]) ?></span>
                <span class="lesson-name"><?= e($lesson[1]) ?></span>
                <span class="lesson-room"><i class="fi fi-rr-marker"></i> <?= e($lesson[2]) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Subjects -->
<div class="section-header"><h2 class="section-title"><i class="fi fi-rr-book"></i> <?= __('subjects_title') ?></h2></div>
<div class="cards-grid" style="grid-template-columns:repeat(auto-fill,minmax(280px,1fr));margin-bottom:40px;">
    <?php if (!empty($subjects)):
        foreach ($subjects as $subject): ?>
        <div class="subject-card">
            <div style="font-size:36px;margin-bottom:14px;"><?= e($subject['icon'] ?? '📚') ?></div>
            <h3 style="font-size:16px;font-weight:700;margin-bottom:8px;"><?= e($subject['name']) ?></h3>
            <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px;line-height:1.6;">
                <?= e($subject['description'] ?: 'Изучение основных концепций и практических применений данной дисциплины.') ?>
            </p>
            <div style="font-size:12px;color:var(--text-muted);margin-bottom:12px;">👩‍🏫 <?= e($subject['teacher_name'] ?? 'Не назначен') ?></div>
            <?php if (isLoggedIn()): ?>
                <a href="assignments.php" class="btn btn-sm btn-outline">📋 Задания</a>
            <?php endif; ?>
        </div>
    <?php endforeach;
    else: ?>
        <div class="card" style="grid-column:1/-1;text-align:center;padding:48px;color:var(--text-muted);">
            <?= __('empty_subjects') ?>
        </div>
    <?php endif; ?>
</div>

<!-- Goals -->
<div class="section-header"><h2 class="section-title"><i class="fi fi-rr-target"></i> <?= __('goals_title') ?></h2></div>
<div class="group-info-grid" style="margin-bottom:40px;">
    <div class="group-info-card">
        <div class="gi-icon" style="background:rgba(229,9,20,0.1);color:var(--primary);"><i class="fi fi-rr-computer"></i></div>
        <div>
            <div class="gi-label"><?= __('tech_goal') ?></div>
            <div style="font-size:14px;font-weight:600;"><?= e($goalTech) ?></div>
        </div>
    </div>
    <div class="group-info-card">
        <div class="gi-icon" style="background:rgba(16,185,129,0.1);color:#10b981;"><i class="fi fi-rr-rocket"></i></div>
        <div>
            <div class="gi-label"><?= __('projects_goal') ?></div>
            <div style="font-size:14px;font-weight:600;"><?= e($goalProject) ?></div>
        </div>
    </div>
    <div class="group-info-card">
        <div class="gi-icon" style="background:rgba(245,158,11,0.1);color:#f59e0b;"><i class="fi fi-rr-briefcase"></i></div>
        <div>
            <div class="gi-label"><?= __('career_goal') ?></div>
            <div style="font-size:14px;font-weight:600;"><?= e($goalCareer) ?></div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
