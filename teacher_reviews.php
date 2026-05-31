<?php
declare(strict_types=1);
require_once 'bootstrap.php';
requireTeacher();

$teacherId = currentUserId();
$request   = new Request();
$tab       = $request->query('tab', 'submissions');

// ── Handle Grading Submissions ──────────────────────────────────────────────
if ($request->isPost() && $request->string('action') === 'grade') {
    if (csrf_validate($request->csrf())) {
        $subId   = $request->int('sub_id');
        $grade   = $request->string('grade');
        $comment = $request->string('teacher_comment');
        $status  = $grade !== '' ? 'graded' : 'submitted';

        db_query(
            "UPDATE assignment_submissions SET grade=?, teacher_comment=?, status=?, graded_at=NOW() WHERE id=?",
            [$grade, $comment, $status, $subId]
        );

        // Notify student
        $info = db_first(
            "SELECT sub.student_id, a.title FROM assignment_submissions sub 
             JOIN assignments a ON a.id = sub.assignment_id WHERE sub.id=?",
            [$subId]
        );
        if ($info) {
            notify(
                (int)$info['student_id'],
                'grade_received',
                'Работа проверена',
                'Ваша работа по заданию "' . $info['title'] . '" оценена: ' . ($grade ?: 'без оценки'),
                '/assignments.php'
            );
        }
        flash_set('success', '✅ Оценка успешно выставлена!');
    }
    redirect('/teacher_reviews.php?tab=submissions');
}

// ── Handle Grading Projects ─────────────────────────────────────────────────
if ($request->isPost() && $request->string('action') === 'grade_project') {
    if (csrf_validate($request->csrf())) {
        $projId    = $request->int('project_id');
        $grade     = $request->string('grade');
        $comment   = $request->string('teacher_comment');
        $newStatus = $request->string('proj_status', 'reviewing');

        db_query(
            "UPDATE projects SET grade=?, teacher_comment=?, status=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?",
            [$grade, $comment, $newStatus, $teacherId, $projId]
        );

        $pi = db_first("SELECT user_id, title FROM projects WHERE id=?", [$projId]);
        if ($pi) {
            notify(
                (int)$pi['user_id'],
                'grade_received',
                'Проект проверен',
                'Ваш проект "' . $pi['title'] . '" проверен. Статус: ' . $newStatus,
                '/projects.php'
            );
        }
        flash_set('success', '✅ Статус проекта обновлен!');
    }
    redirect('/teacher_reviews.php?tab=projects');
}

// ── Load Data ───────────────────────────────────────────────────────────────
$subs = db_all("
    SELECT sub.*, u.full_name AS student_name, a.title AS assignment_title, a.max_grade
    FROM assignment_submissions sub
    JOIN users u ON u.id = sub.student_id
    JOIN assignments a ON a.id = sub.assignment_id
    WHERE a.teacher_id=?
    ORDER BY FIELD(sub.status,'submitted','late','returned','graded'), sub.submitted_at DESC
", [$teacherId]);

$projects = db_all("
    SELECT p.*, u.full_name AS student_name, s.name AS subject_name
    FROM projects p
    JOIN users u ON u.id = p.user_id
    LEFT JOIN subjects s ON s.id = p.subject_id
    WHERE p.status IN ('submitted','reviewing','approved','rejected')
    ORDER BY p.submitted_at DESC
");

$pendingSubsCount = count(array_filter($subs, fn($s) => in_array($s['status'], ['submitted', 'late'])));
$pendingProjsCount = count(array_filter($projects, fn($p) => in_array($p['status'], ['submitted', 'reviewing'])));

// Load Test Attempts
$testAttempts = db_all("
    SELECT ta.*, u.full_name AS student_name, t.title AS test_title
    FROM test_attempts ta
    JOIN users u ON u.id = ta.student_id
    JOIN tests t ON t.id = ta.test_id
    WHERE t.teacher_id = ?
    ORDER BY ta.started_at DESC
", [$teacherId]);

const PAGE_TITLE = 'Проверка работ';
include 'includes/header.php';
?>

<div class="section-header">
    <div>
        <h1 class="section-title">🔍 Проверка работ</h1>
        <p class="text-muted">Оценивайте сданные задания и проекты студентов</p>
    </div>
    <a href="/teacher_dashboard.php" class="btn btn-sm btn-secondary">← В кабинет</a>
</div>

<div class="tabs" style="margin-bottom: 32px; background: var(--surface-2); padding: 6px; border-radius: 16px; display: flex; gap: 4px;">
    <button class="tab-btn <?= $tab === 'submissions' ? 'active' : '' ?>" onclick="switchTab('submissions')" style="flex:1; border:none; padding:12px; border-radius:12px; font-weight:700; cursor:pointer; background:<?= $tab === 'submissions' ? 'white' : 'transparent' ?>; box-shadow:<?= $tab === 'submissions' ? 'var(--shadow-sm)' : 'none' ?>;">
        📋 Задания <?= $pendingSubsCount > 0 ? '<span class="badge" style="background:var(--primary); color:white; margin-left:6px; border:none;">'.$pendingSubsCount.'</span>' : '' ?>
    </button>
    <button class="tab-btn <?= $tab === 'projects' ? 'active' : '' ?>" onclick="switchTab('projects')" style="flex:1; border:none; padding:12px; border-radius:12px; font-weight:700; cursor:pointer; background:<?= $tab === 'projects' ? 'white' : 'transparent' ?>; box-shadow:<?= $tab === 'projects' ? 'var(--shadow-sm)' : 'none' ?>;">
        📁 Проекты <?= $pendingProjsCount > 0 ? '<span class="badge" style="background:var(--primary); color:white; margin-left:6px; border:none;">'.$pendingProjsCount.'</span>' : '' ?>
    </button>
    <button class="tab-btn <?= $tab === 'tests' ? 'active' : '' ?>" onclick="switchTab('tests')" style="flex:1; border:none; padding:12px; border-radius:12px; font-weight:700; cursor:pointer; background:<?= $tab === 'tests' ? 'white' : 'transparent' ?>; box-shadow:<?= $tab === 'tests' ? 'var(--shadow-sm)' : 'none' ?>;">
        🔒 Тесты (Прокторинг)
    </button>
</div>

<?php $ok = flash_get('success'); ?>
<?php if ($ok): ?><div class="msg ok"><?= e($ok) ?></div><?php endif; ?>

<!-- Tab: Submissions -->
<div id="tab-submissions" <?= $tab !== 'submissions' ? 'style="display:none"' : '' ?>>
    <?php if (empty($subs)): ?>
        <div class="card" style="text-align: center; padding: 60px;">
            <div style="font-size: 48px; margin-bottom: 12px;">✅</div>
            <h3>Нет работ на проверку</h3>
            <p class="text-muted">Все задания проверены или ещё не сданы студентами.</p>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <?php foreach ($subs as $sub):
                $isPending = in_array($sub['status'], ['submitted','late']);
            ?>
                <div class="card card-flat" style="padding: 24px; <?= !$isPending ? 'opacity: 0.8;' : '' ?>">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 16px;">
                        <div style="display: flex; align-items: center; gap: 14px;">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode((string)$sub['student_name']) ?>&background=random&size=100" style="width: 48px; height: 48px; border-radius: 12px;" alt="">
                            <div>
                                <div style="font-weight: 800; font-size: 16px;"><?= e((string)$sub['student_name']) ?></div>
                                <div class="text-muted" style="font-size: 13px;">📋 <?= e((string)$sub['assignment_title']) ?> &middot; <?= time_ago((string)$sub['submitted_at']) ?></div>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <?php if ($sub['status'] === 'late'): ?>
                                <span class="badge" style="background:#fef2f2; color:#991b1b; border-color:#fecaca;">⏰ Позже срока</span>
                            <?php elseif ($sub['status'] === 'graded'): ?>
                                <span class="badge" style="background:#f0fdf4; color:#166534; border-color:#bbf7d0;">✅ Оценено: <?= e((string)$sub['grade']) ?></span>
                            <?php else: ?>
                                <span class="badge" style="background:var(--primary-light); color:var(--primary); border:none;">📤 Сдано</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($sub['comment']): ?>
                        <div style="background: var(--surface-2); padding: 12px 16px; border-radius: 12px; font-size: 14px; margin-bottom: 16px;">
                            <strong style="color: var(--text-muted); font-size: 11px; text-transform: uppercase;">Комментарий студента:</strong><br>
                            <?= nl2br(e((string)$sub['comment'])) ?>
                        </div>
                    <?php endif; ?>

                    <div style="display: flex; gap: 8px; margin-bottom: 20px;">
                        <?php if ($sub['file_path']): ?>
                            <a href="<?= e((string)$sub['file_path']) ?>" class="btn btn-sm btn-secondary" download>📥 Скачать файл</a>
                            <a href="/ai_analyze.php?type=submission&id=<?= (int)$sub['id'] ?>" class="btn btn-sm" style="background:#10b981; border:none; color:white;" target="_blank">🤖 Анализ ИИ</a>
                        <?php endif; ?>
                        <?php if ($sub['project_id']): ?>
                            <a href="/project_view.php?id=<?= (int)$sub['project_id'] ?>" class="btn btn-sm btn-ghost" target="_blank">👁 Проект</a>
                        <?php endif; ?>
                    </div>

                    <?php if ($isPending): ?>
                        <div style="background: var(--surface-2); padding: 20px; border-radius: 16px;">
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="grade">
                                <input type="hidden" name="sub_id" value="<?= (int)$sub['id'] ?>">
                                
                                <div class="grid-2" style="grid-template-columns: 140px 1fr; gap: 16px; align-items: start;">
                                    <div class="form-group" style="margin:0;">
                                        <label style="font-size: 11px;">Оценка (из <?= (int)$sub['max_grade'] ?>)</label>
                                        <input type="text" name="grade" placeholder="Напр: 95" style="background:white; padding:10px;">
                                    </div>
                                    <div class="form-group" style="margin:0;">
                                        <label style="font-size: 11px;">Комментарий преподавателя</label>
                                        <input type="text" name="teacher_comment" placeholder="Напишите замечания..." style="background:white; padding:10px;">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-sm" style="margin-top: 16px; width: 100%;">💾 Сохранить и уведомить</button>
                            </form>
                        </div>
                    <?php elseif ($sub['teacher_comment']): ?>
                        <div style="background: #f0fdf4; padding: 12px 16px; border-radius: 12px; font-size: 14px; border: 1px solid #bbf7d0;">
                            <strong style="color: #166534; font-size: 11px; text-transform: uppercase;">Ваш комментарий:</strong><br>
                            <?= e((string)$sub['teacher_comment']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Tab: Projects -->
<div id="tab-projects" <?= $tab !== 'projects' ? 'style="display:none"' : '' ?>>
    <?php if (empty($projects)): ?>
        <div class="card" style="text-align: center; padding: 60px;">
            <div style="font-size: 48px; margin-bottom: 12px;">📁</div>
            <h3>Проектов пока нет</h3>
            <p class="text-muted">Студенты ещё не добавили свои проекты в базу.</p>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <?php foreach ($projects as $proj): ?>
                <div class="card card-flat" style="padding: 24px;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 16px;">
                        <div style="display: flex; align-items: center; gap: 14px;">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode((string)$proj['student_name']) ?>&background=random&size=100" style="width: 48px; height: 48px; border-radius: 12px;" alt="">
                            <div>
                                <div style="font-weight: 800; font-size: 16px;"><?= e((string)$proj['student_name']) ?></div>
                                <div class="text-muted" style="font-size: 13px;">📁 <?= e((string)$proj['title']) ?> &middot; <?= time_ago((string)($proj['submitted_at'] ?? $proj['created_at'])) ?></div>
                            </div>
                        </div>
                        <div><?= project_status_badge((string)$proj['status']) ?></div>
                    </div>

                    <p style="font-size: 14px; margin-bottom: 16px; line-height: 1.6;"><?= e(mb_substr((string)$proj['description'], 0, 200)) ?>...</p>

                    <div style="display: flex; gap: 8px; margin-bottom: 20px;">
                        <a href="/project_view.php?id=<?= (int)$proj['id'] ?>" class="btn btn-sm btn-ghost" target="_blank">👁 Просмотреть</a>
                        <a href="/ai_analyze.php?type=project&id=<?= (int)$proj['id'] ?>" class="btn btn-sm" style="background:#10b981; border:none; color:white;" target="_blank">🤖 Анализ ИИ</a>
                        <?php if ($proj['link_url']): ?>
                            <a href="<?= e((string)$proj['link_url']) ?>" class="btn btn-sm btn-secondary" target="_blank">🔗 Ссылка</a>
                        <?php endif; ?>
                    </div>

                    <div style="background: var(--surface-2); padding: 20px; border-radius: 16px;">
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="grade_project">
                            <input type="hidden" name="project_id" value="<?= (int)$proj['id'] ?>">
                            
                            <div class="grid-3" style="grid-template-columns: 100px 160px 1fr; gap: 16px; align-items: start;">
                                <div class="form-group" style="margin:0;">
                                    <label style="font-size: 11px;">Оценка</label>
                                    <input type="text" name="grade" value="<?= e((string)($proj['grade'] ?? '')) ?>" style="background:white; padding:10px;">
                                </div>
                                <div class="form-group" style="margin:0;">
                                    <label style="font-size: 11px;">Статус</label>
                                    <select name="proj_status" style="background:white; padding:10px;">
                                        <option value="reviewing" <?= $proj['status'] === 'reviewing' ? 'selected' : '' ?>>🔍 На проверке</option>
                                        <option value="approved"  <?= $proj['status'] === 'approved' ? 'selected' : '' ?>>✅ Одобрен</option>
                                        <option value="rejected"  <?= $proj['status'] === 'rejected' ? 'selected' : '' ?>>❌ Отклонен</option>
                                    </select>
                                </div>
                                <div class="form-group" style="margin:0;">
                                    <label style="font-size: 11px;">Комментарий</label>
                                    <input type="text" name="teacher_comment" value="<?= e((string)($proj['teacher_comment'] ?? '')) ?>" placeholder="Замечания..." style="background:white; padding:10px;">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-sm" style="margin-top: 16px; width: 100%;">💾 Обновить статус и оценку</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Tab: Tests -->
<div id="tab-tests" <?= $tab !== 'tests' ? 'style="display:none"' : '' ?>>
    <?php if (empty($testAttempts)): ?>
        <div class="card" style="text-align: center; padding: 60px;">
            <div style="font-size: 48px; margin-bottom: 12px;">🔒</div>
            <h3>Попыток сдачи тестов пока нет</h3>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <?php foreach ($testAttempts as $ta): ?>
                <div class="card card-flat" style="padding: 24px; border-left: 4px solid <?= $ta['warnings_count'] > 0 ? 'var(--error)' : 'var(--success)' ?>;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                        <div>
                            <div style="font-weight: 800; font-size: 16px;"><?= e((string)$ta['student_name']) ?></div>
                            <div class="text-muted" style="font-size: 13px;">📝 <?= e((string)$ta['test_title']) ?> &middot; <?= time_ago((string)$ta['started_at']) ?></div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 20px; font-weight: 800; color: var(--primary);"><?= (int)$ta['score'] ?>%</div>
                            <div class="text-muted" style="font-size: 11px;">БАЛЛ</div>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 16px; align-items: center; margin-top: 12px;">
                        <span class="badge" style="background: <?= $ta['warnings_count'] >= 3 ? 'var(--error)' : ($ta['warnings_count'] > 0 ? 'var(--warning)' : 'var(--success-light)') ?>; color: <?= $ta['warnings_count'] > 0 ? 'white' : 'var(--success)' ?>; border:none;">
                            ⚠️ Нарушений: <?= (int)$ta['warnings_count'] ?>
                        </span>
                        <span class="badge" style="background: var(--surface-2); border: none;">
                            📊 Статус: <?= e((string)$ta['status']) ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</div>

<script>
function switchTab(tab) {
    document.getElementById('tab-submissions').style.display = tab === 'submissions' ? 'block' : 'none';
    document.getElementById('tab-projects').style.display    = tab === 'projects'    ? 'block' : 'none';
    document.getElementById('tab-tests').style.display       = tab === 'tests'       ? 'block' : 'none';
    
    document.querySelectorAll('.tab-btn').forEach(btn => {
        const isActive = btn.getAttribute('onclick').includes(tab);
        btn.style.background = isActive ? 'white' : 'transparent';
        btn.style.boxShadow = isActive ? 'var(--shadow-sm)' : 'none';
    });
    
    const url = new URL(window.location);
    url.searchParams.set('tab', tab);
    window.history.replaceState({}, '', url);
}
</script>

<?php include 'includes/footer.php'; ?>
