<?php
declare(strict_types=1);
require_once 'bootstrap.php';
requireTeacher();

$teacherId = currentUserId();
$role = currentRole();

// Stats using new helpers
$totalAssignments = (int) db_value("SELECT COUNT(*) FROM assignments WHERE teacher_id=?", [$teacherId]);
$pendingReviews = (int) db_value(
    "SELECT COUNT(*) FROM assignment_submissions sub
     JOIN assignments a ON a.id = sub.assignment_id
     WHERE a.teacher_id=? AND sub.status='submitted'",
    [$teacherId]
);
$totalProjectsCount = (int) db_value("SELECT COUNT(*) FROM projects WHERE status = ?", [ProjectStatus::Submitted->value]);

// My subjects
$mySubjects = db_all("SELECT * FROM subjects WHERE teacher_id = ? ORDER BY name", [$teacherId]);

// Recent submissions
$recentSubs = db_all("
    SELECT sub.*, u.full_name AS student_name, a.title AS assignment_title
    FROM assignment_submissions sub
    JOIN users u ON u.id = sub.student_id
    JOIN assignments a ON a.id = sub.assignment_id
    WHERE a.teacher_id=? AND sub.status IN ('submitted','late')
    ORDER BY sub.submitted_at DESC LIMIT 6
", [$teacherId]);

const PAGE_TITLE = 'Кабинет преподавателя';
include 'includes/header.php';
?>

<div class="dashboard-hero">
    <div style="flex:1;">
        <p class="text-muted" style="font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 4px;">
            <?= $role->badge() ?> АУБ-1-24 &middot; МФТИТ ОшГУ
        </p>
        <h1 style="font-size: 32px; font-weight: 800; margin-bottom: 12px;">
            <?= e(currentUserName()) ?>
        </h1>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="/teacher_assignments.php" class="btn btn-sm">📝 Новое задание</a>
            <a href="/teacher_test_builder.php" class="btn btn-sm" style="background: var(--primary);">🤖 ИИ Тесты</a>
            <a href="/profile.php" class="btn btn-sm btn-outline">👤 Редактировать профиль</a>
            <?php if (isAdmin()): ?>
                <a href="/admin/" class="btn btn-sm btn-secondary">⚙️ Админ-панель</a>
            <?php endif; ?>
        </div>
    </div>
    <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">
        <div class="badge" style="background: var(--surface-2); border-color: var(--border);">
            📅 <?= date('d.m.Y') ?>
        </div>
    </div>
</div>

<div class="grid-4" style="margin-bottom: 40px;">
    <div class="stat-card">
        <div class="stat-value" style="color: #3b82f6;"><?= $totalAssignments ?></div>
        <div class="stat-label">Заданий создано</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color: var(--primary);"><?= $pendingReviews ?></div>
        <div class="stat-label">На проверке</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color: #10b981;"><?= $totalProjectsCount ?></div>
        <div class="stat-label">Проектов в базе</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color: #f59e0b;"><?= count($mySubjects) ?></div>
        <div class="stat-label">Мои предметы</div>
    </div>
</div>

<div class="grid-2" style="align-items: start; margin-bottom: 40px;">
    <!-- Recent submissions -->
    <div>
        <div class="section-header">
            <h2 class="section-title" style="font-size: 20px;">🔍 На проверку</h2>
            <a href="/teacher_reviews.php" class="btn btn-sm btn-ghost">Все →</a>
        </div>
        <div style="display: flex; flex-direction: column; gap: 12px;">
            <?php if ($recentSubs): ?>
                <?php foreach ($recentSubs as $sub): ?>
                    <div class="card card-flat" style="display: flex; justify-content: space-between; align-items: center; padding: 16px 20px;">
                        <div style="min-width: 0;">
                            <div style="font-weight: 700; font-size: 15px; margin-bottom: 4px;" class="truncate"><?= e($sub['student_name']) ?></div>
                            <div class="text-muted" style="font-size: 13px;">📋 <?= e($sub['assignment_title']) ?></div>
                            <div class="text-muted" style="font-size: 12px; margin-top: 4px;"><?= time_ago($sub['submitted_at']) ?></div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <?php if ($sub['status'] === 'late'): ?>
                                <span class="badge" style="background: rgba(239,68,68,0.1); color: #ef4444; border:none;">Опоздание</span>
                            <?php endif; ?>
                            <a href="/teacher_review_item.php?id=<?= (int)$sub['id'] ?>" class="btn btn-sm btn-outline">Проверить</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="card" style="text-align: center; padding: 32px; color: var(--text-muted);">
                    Все работы проверены! ✨
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick actions & My subjects -->
    <div>
        <div class="section-header">
            <h2 class="section-title" style="font-size: 20px;">🚀 Быстрый доступ</h2>
        </div>
        <div class="grid-2" style="margin-bottom: 24px;">
            <a href="/teacher_assignments.php" class="service-tile" style="padding: 20px;">
                <div class="service-icon" style="font-size: 24px;">📝</div>
                <h3 style="font-size: 15px; margin: 0;">Задания</h3>
                <p class="text-muted" style="font-size: 12px; margin: 0;">Создать или изменить</p>
            </a>
            <a href="/students.php" class="service-tile" style="padding: 20px;">
                <div class="service-icon" style="font-size: 24px;">👥</div>
                <h3 style="font-size: 15px; margin: 0;">Студенты</h3>
                <p class="text-muted" style="font-size: 12px; margin: 0;">Список и успеваемость</p>
            </a>
        </div>

        <div class="section-header">
            <h2 class="section-title" style="font-size: 18px;">📚 Мои предметы</h2>
        </div>
        <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 24px;">
            <?php if ($mySubjects): ?>
                <?php foreach ($mySubjects as $s): ?>
                    <div class="card card-flat" style="display: flex; align-items: center; gap: 12px; padding: 12px 16px;">
                        <span style="font-size: 24px;"><?= e($s['icon'] ?? '📚') ?></span>
                        <div style="font-weight: 700; font-size: 14px;"><?= e($s['name']) ?></div>
                        <a href="/subject_view.php?id=<?= (int)$s['id'] ?>" class="btn btn-sm btn-ghost" style="margin-left: auto;">🔗</a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-muted" style="font-size: 13px;">Вы пока не привязаны ни к одному предмету.</p>
            <?php endif; ?>
        </div>

        <!-- NEW: Shared Materials -->
        <div class="section-header">
            <h2 class="section-title" style="font-size: 18px;">📢 Рассылка материалов (Live)</h2>
        </div>
        <div class="card glass-panel" style="padding: 20px;">
            <form action="teacher_share_material.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="form-group">
                    <input type="text" name="title" class="form-control" placeholder="Тема урока / Название материала" required>
                </div>
                <div class="form-group">
                    <textarea name="content" class="form-control" placeholder="Текст конспекта или ссылка на презентацию" rows="3" required></textarea>
                </div>
                <button type="submit" class="btn" style="width: 100%; font-size: 14px;">🚀 Отправить студентам</button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
