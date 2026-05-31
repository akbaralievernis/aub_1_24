<?php
declare(strict_types=1);
require_once 'bootstrap.php';
requireTeacher();

$teacherId = currentUserId();
$request   = new Request();
$action    = $request->query('action', 'list');
$assignId  = $request->int('id');

// ── Handle POST (create/edit/delete/toggle) ──────────────────────────────────
if ($request->isPost()) {
    if (!csrf_validate($request->csrf())) {
        flash_set('error', 'Ошибка безопасности (CSRF).');
        redirect('/teacher_assignments.php');
    }

    $postAction = $request->string('action');

    // Delete
    if ($postAction === 'delete' && $assignId > 0) {
        db_query("DELETE FROM assignments WHERE id=? AND teacher_id=?", [$assignId, $teacherId]);
        flash_set('success', 'Задание удалено.');
        redirect('/teacher_assignments.php');
    }

    // Toggle status
    if ($postAction === 'toggle' && $assignId > 0) {
        db_query("UPDATE assignments SET is_active = NOT is_active WHERE id=? AND teacher_id=?", [$assignId, $teacherId]);
        redirect('/teacher_assignments.php');
    }

    // Create / Edit
    if ($postAction === 'create' || $postAction === 'edit') {
        $title       = $request->string('title');
        $description = $request->string('description');
        $subjectId   = $request->int('subject_id') ?: null;
        $deadline    = $request->string('deadline') ?: null;
        $maxGrade    = max(1, $request->int('max_grade', 100));
        $aiCriteria  = $request->string('ai_criteria');

        if ($title === '' || $description === '') {
            flash_set('error', 'Пожалуйста, заполните название и описание.');
            redirect('/teacher_assignments.php?action=' . $action . ($assignId > 0 ? '&id=' . $assignId : ''));
        }

        $filePath = null;
        $fileOrig = null;
        if (!empty($_FILES['assignment_file']['name'])) {
            $up = upload_file('assignment_file', 'uploads/assignments');
            if ($up) {
                $filePath = $up['path'];
                $fileOrig = $up['original'];
            }
        }

        if ($postAction === 'create') {
            db_query(
                "INSERT INTO assignments (teacher_id, subject_id, title, description, ai_criteria, deadline, max_grade, file_path, file_original_name) VALUES (?,?,?,?,?,?,?,?,?)",
                [$teacherId, $subjectId, $title, $description, $aiCriteria, $deadline, $maxGrade, $filePath, $fileOrig]
            );
            
            // Notify students
            $students = db_all("SELECT id FROM users WHERE role='student'");
            foreach ($students as $s) {
                notify($s['id'], 'new_assignment', 'Новое задание', 'Учитель добавил задание: ' . $title, '/assignments.php');
            }
            flash_set('success', '✅ Задание успешно создано!');
        } else {
            $params = [$subjectId, $title, $description, $aiCriteria, $deadline, $maxGrade];
            $fileSql = "";
            if ($filePath) {
                $fileSql = ", file_path=?, file_original_name=?";
                $params[] = $filePath;
                $params[] = $fileOrig;
            }
            $params[] = $assignId;
            $params[] = $teacherId;
            db_query("UPDATE assignments SET subject_id=?, title=?, description=?, ai_criteria=?, deadline=?, max_grade=? $fileSql WHERE id=? AND teacher_id=?", $params);
            flash_set('success', '✅ Изменения сохранены.');
        }
        redirect('/teacher_assignments.php');
    }
}

// ── Prepare data for view ────────────────────────────────────────────────────
$subjects = db_all("SELECT * FROM subjects ORDER BY name");
$editData = ['title' => '', 'description' => '', 'subject_id' => '', 'deadline' => '', 'max_grade' => 100];
if ($action === 'edit' && $assignId > 0) {
    $row = db_first("SELECT * FROM assignments WHERE id=? AND teacher_id=?", [$assignId, $teacherId]);
    if ($row) $editData = $row;
}

$assignments = db_all("
    SELECT a.*, s.name AS subject_name,
    (SELECT COUNT(*) FROM assignment_submissions sub WHERE sub.assignment_id=a.id) AS sub_count,
    (SELECT COUNT(*) FROM assignment_submissions sub WHERE sub.assignment_id=a.id AND sub.status IN ('submitted','late')) AS pending_count
    FROM assignments a LEFT JOIN subjects s ON s.id=a.subject_id
    WHERE a.teacher_id=? ORDER BY a.created_at DESC
", [$teacherId]);

const PAGE_TITLE = 'Управление заданиями';
include 'includes/header.php';
?>

<div class="section-header">
    <div>
        <h1 class="section-title">📋 Управление заданиями</h1>
        <p class="text-muted">Создавайте и редактируйте учебные задачи для группы</p>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="/teacher_dashboard.php" class="btn btn-sm btn-secondary">← В кабинет</a>
        <a href="/teacher_assignments.php?action=create" class="btn btn-sm">+ Создать</a>
    </div>
</div>

<?php $ok = flash_get('success'); $err = flash_get('error'); ?>
<?php if ($ok):  ?><div class="msg ok"><?= e($ok) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg error"><?= e($err) ?></div><?php endif; ?>

<?php if ($action === 'create' || $action === 'edit'): ?>
    <div class="card" style="margin-bottom: 40px; padding: 32px;">
        <h2 style="font-size: 20px; font-weight: 800; margin-bottom: 24px;">
            <?= $action === 'create' ? '➕ Новое задание' : '✏️ Редактирование задания' ?>
        </h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="<?= $action ?>">

            <div class="form-group">
                <label>Название задания *</label>
                <input type="text" name="title" required value="<?= e($editData['title']) ?>" placeholder="Введите название...">
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Предмет</label>
                    <select name="subject_id">
                        <option value="">— Выберите предмет —</option>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?= (int)$s['id'] ?>" <?= ($editData['subject_id'] ?? '') == $s['id'] ? 'selected' : '' ?>>
                                <?= e($s['icon'] ?? '') ?> <?= e($s['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Максимальный балл</label>
                    <input type="number" name="max_grade" min="1" max="1000" value="<?= (int)($editData['max_grade'] ?? 100) ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Описание задания *</label>
                <textarea name="description" rows="4" required placeholder="Подробно опишите требования и критерии..."><?= e($editData['description']) ?></textarea>
            </div>

            <div class="form-group" style="background: rgba(139, 92, 246, 0.05); padding: 20px; border-radius: 12px; border: 1px dashed var(--primary);">
                <label style="color: var(--primary); font-weight: 800;">🤖 Критерии для ИИ-проверки (Премиум)</label>
                <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 10px;">
                    Опишите условия, которые ИИ должен проверить в работе студента. Если они не будут выполнены, ИИ отклонит работу.
                </p>
                <textarea name="ai_criteria" rows="3" placeholder="Например: Код должен содержать комментарии, использовать циклы и не содержать глобальных переменных."><?= e($editData['ai_criteria'] ?? '') ?></textarea>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Срок сдачи (дедлайн)</label>
                    <input type="datetime-local" name="deadline" value="<?= $editData['deadline'] ? date('Y-m-d\TH:i', strtotime((string)$editData['deadline'])) : '' ?>">
                </div>
                <div class="form-group">
                    <label>📎 Прикрепить файл</label>
                    <input type="file" name="assignment_file">
                    <?php if (!empty($editData['file_original_name'])): ?>
                        <div style="font-size: 12px; color: var(--text-muted); margin-top: 6px;">
                            Текущий: <span class="font-mono"><?= e($editData['file_original_name']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:24px;">
                <a href="/teacher_assignments.php" class="btn btn-ghost">Отмена</a>
                <button type="submit" class="btn">
                    <?= $action === 'create' ? '📤 Создать задание' : '💾 Сохранить изменения' ?>
                </button>
            </div>
        </form>
    </div>
<?php endif; ?>

<div style="display: flex; flex-direction: column; gap: 16px;">
    <?php if (empty($assignments)): ?>
        <div class="card" style="text-align: center; padding: 60px;">
            <div style="font-size: 48px; margin-bottom: 12px;">📋</div>
            <h3>Вы ещё не создали ни одного задания</h3>
            <p class="text-muted">Нажмите кнопку «Создать», чтобы опубликовать первую задачу для студентов.</p>
        </div>
    <?php else: ?>
        <?php foreach ($assignments as $a):
            $isDeadlinePast = $a['deadline'] && strtotime((string)$a['deadline']) < time();
        ?>
            <div class="card card-flat" style="padding: 24px; border-left: 4px solid <?= $a['is_active'] ? 'var(--primary)' : 'var(--text-light)' ?>;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 300px;">
                        <div style="display:flex; align-items:center; gap:10px; margin-bottom:8px;">
                            <h3 style="margin: 0; font-size: 18px;"><?= e($a['title']) ?></h3>
                            <?php if ($a['is_active']): ?>
                                <span class="badge badge-success">Активно</span>
                            <?php else: ?>
                                <span class="badge">Скрыто</span>
                            <?php endif; ?>
                        </div>
                        <div class="text-muted" style="font-size: 13px; display: flex; gap: 16px; flex-wrap: wrap;">
                            <span>📚 <?= e($a['subject_name'] ?? 'Без предмета') ?></span>
                            <span>⭐ Макс: <?= (int)$a['max_grade'] ?></span>
                            <?php if ($a['deadline']): ?>
                                <span style="<?= $isDeadlinePast ? 'color:var(--primary); font-weight:700;' : '' ?>">
                                    ⏰ <?= date('d.m.Y H:i', strtotime((string)$a['deadline'])) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="display: flex; gap: 12px; align-items: center;">
                        <div style="text-align: right;">
                            <div style="font-size: 20px; font-weight: 800;"><?= (int)$a['sub_count'] ?></div>
                            <div class="text-muted" style="font-size: 11px; text-transform: uppercase;">Сдано</div>
                        </div>
                        <?php if ($a['pending_count'] > 0): ?>
                            <div style="text-align: right; background: var(--primary-light); padding: 4px 12px; border-radius: 12px;">
                                <div style="font-size: 20px; font-weight: 800; color: var(--primary);"><?= (int)$a['pending_count'] ?></div>
                                <div class="text-muted" style="font-size: 11px; text-transform: uppercase; color: var(--primary);">Новых</div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="margin-top: 20px; display: flex; gap: 8px; flex-wrap: wrap;">
                    <a href="/teacher_reviews.php?assignment_id=<?= (int)$a['id'] ?>" class="btn btn-sm btn-secondary">🔍 Проверить работы</a>
                    <a href="/teacher_assignments.php?action=edit&id=<?= (int)$a['id'] ?>" class="btn btn-sm btn-ghost">✏️ Ред.</a>
                    
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-ghost">
                            <?= $a['is_active'] ? '⏸ Скрыть' : '▶ Опубликовать' ?>
                        </button>
                    </form>

                    <form method="POST" style="display: inline;" onsubmit="return confirm('Удалить это задание и все связанные с ним работы студентов?')">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger">🗑</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
