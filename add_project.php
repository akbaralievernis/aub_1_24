<?php
require_once 'bootstrap.php';
requireAuth();

$pdo    = db();
$userId = currentUserId();
$editId = (int)($_GET['edit'] ?? 0);
$editing = false;
$proj = ['title'=>'','description'=>'','link_url'=>'','tags'=>'','subject_id'=>'','is_public'=>1,'status'=>'submitted'];

if ($editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE id=? AND user_id=?");
    $stmt->execute([$editId, $userId]);
    $row = $stmt->fetch();
    if ($row && in_array($row['status'], ['draft','rejected'])) {
        $editing = true;
        $proj = $row;
    } else {
        flash_set('error', 'Нельзя редактировать этот проект.');
        redirect('projects.php');
    }
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $error = 'Ошибка безопасности.';
    } else {
        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $linkUrl     = trim($_POST['link_url'] ?? '');
        $tags        = trim($_POST['tags'] ?? '');
        $subjectId   = (int)($_POST['subject_id'] ?? 0) ?: null;
        $isPublic    = isset($_POST['is_public']) ? 1 : 0;
        $status      = isset($_POST['save_draft']) ? 'draft' : 'submitted';

        if ($title === '') {
            $error = 'Название проекта обязательно.';
        } elseif (!$linkUrl && empty($_FILES['project_file']['name']) && !$editing) {
            $error = 'Загрузите файл или укажите ссылку на проект.';
        } else {
            $filePath = $editing ? ($proj['file_path'] ?? null) : null;
            $fileOriginal = $editing ? ($proj['file_original_name'] ?? null) : null;
            $fileSize = $editing ? ($proj['file_size'] ?? null) : null;

            if (!empty($_FILES['project_file']['name'])) {
                $uploaded = upload_file('project_file', 'uploads/projects');
                if ($uploaded) {
                    // Delete old file if editing
                    if ($editing && $proj['file_path'] && file_exists($proj['file_path'])) {
                        @unlink($proj['file_path']);
                    }
                    $filePath     = $uploaded['path'];
                    $fileOriginal = $uploaded['original'];
                    $fileSize     = $uploaded['size'];
                } else {
                    $error = 'Ошибка загрузки файла (макс. 50 МБ).';
                }
            }

            if (!$error) {
                if ($editing) {
                    $stmt = $pdo->prepare("UPDATE projects SET title=?,description=?,subject_id=?,link_url=?,tags=?,
                                           file_path=?,file_original_name=?,file_size=?,is_public=?,status=?,
                                           submitted_at=IF(?='submitted',NOW(),submitted_at),updated_at=NOW()
                                           WHERE id=? AND user_id=?");
                    $stmt->execute([$title,$description,$subjectId,$linkUrl,$tags,
                                    $filePath,$fileOriginal,$fileSize,$isPublic,$status,
                                    $status,$editId,$userId]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO projects (user_id,subject_id,title,description,link_url,tags,
                                           file_path,file_original_name,file_size,is_public,status,submitted_at)
                                           VALUES (?,?,?,?,?,?,?,?,?,?,?,IF(?='submitted',NOW(),NULL))");
                    $stmt->execute([$userId,$subjectId,$title,$description,$linkUrl,$tags,
                                    $filePath,$fileOriginal,$fileSize,$isPublic,$status,$status]);
                }

                $projectId = $editing ? $editId : (int) $pdo->lastInsertId();

                if ($status === 'submitted') {
                    log_activity($userId, $editing ? 'project_submitted' : 'project_added', 'project', $projectId, ['title' => $title]);
                    // Notify teachers
                    $teachers = $pdo->query("SELECT id FROM users WHERE role IN ('teacher','admin')")->fetchAll();
                    foreach ($teachers as $t) {
                        notify((int) $t['id'], 'submission', 'Новая работа',
                            'Студент сдал проект: ' . $title, 'teacher_reviews.php');
                    }
                    flash_set('success', '📤 Проект отправлен на проверку учителю!');
                } else {
                    if (!$editing) {
                        log_activity($userId, 'project_added', 'project', $projectId, ['title' => $title]);
                    }
                    flash_set('success', '💾 Черновик сохранён.');
                }
                redirect('projects.php');
            }
        }
    }
}

$subjects = $pdo->query("SELECT * FROM subjects ORDER BY name ASC")->fetchAll();
include 'includes/header.php';
?>

<div class="form-section glass-panel" style="padding:40px;border-radius:24px;margin-top:20px;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
        <div>
            <h2 class="section-title"><?= $editing ? '✏️ Редактировать проект' : '📁 Загрузить проект' ?></h2>
            <p style="color:var(--text-muted);margin-top:8px;">Учитель увидит вашу работу и оставит комментарий</p>
        </div>
        <a href="projects.php" class="btn btn-small btn-outline">← Мои проекты</a>
    </div>

    <?php if ($error): ?><div class="msg error"><?= e($error) ?></div><?php endif; ?>

    <form method="POST" action="add_project.php<?= $editing ? '?edit='.$editId : '' ?>" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="form-grid">
            <div class="form-group" style="grid-column:1/-1;">
                <label for="title">📌 Название проекта *</label>
                <input type="text" id="title" name="title" required
                       value="<?= e($proj['title']) ?>"
                       placeholder="Например: Веб-сайт для местного бизнеса">
            </div>
            <div class="form-group">
                <label for="subject_id">📚 Предмет (необязательно)</label>
                <select id="subject_id" name="subject_id">
                    <option value="">— Выберите предмет —</option>
                    <?php foreach ($subjects as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= ($proj['subject_id'] ?? '') == $s['id'] ? 'selected' : '' ?>>
                            <?= e($s['icon'] ?? '') ?> <?= e($s['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="tags">🏷 Теги (через запятую)</label>
                <input type="text" id="tags" name="tags"
                       value="<?= e($proj['tags'] ?? '') ?>"
                       placeholder="PHP, JavaScript, дизайн">
            </div>
        </div>

        <div class="form-group" style="margin-top:16px;">
            <label for="description">📝 Описание проекта</label>
            <textarea id="description" name="description" rows="5"
                      placeholder="Расскажите о проекте: что делает, как работает, какие технологии использованы..."><?= e($proj['description'] ?? '') ?></textarea>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:16px;" class="form-grid">
            <div class="form-group">
                <label>📎 Файл проекта (PDF, DOCX, ZIP, и др., макс. 50 МБ)</label>
                <div class="file-upload-wrapper">
                    <input type="file" name="project_file" accept="*/*">
                </div>
                <?php if ($editing && $proj['file_original_name']): ?>
                    <small style="color:var(--text-muted);">Текущий файл: <?= e($proj['file_original_name']) ?></small>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="link_url">🔗 Ссылка на проект (GitHub, Google Drive, и т.д.)</label>
                <input type="url" id="link_url" name="link_url"
                       value="<?= e($proj['link_url'] ?? '') ?>"
                       placeholder="https://github.com/username/project">
            </div>
        </div>

        <div class="check" style="margin-top:20px;">
            <input type="checkbox" id="is_public" name="is_public" <?= ($proj['is_public'] ?? 1) ? 'checked' : '' ?>>
            <label for="is_public">👁 Показывать проект в публичном профиле</label>
        </div>

        <div style="margin-top:32px;display:flex;gap:12px;flex-wrap:wrap;justify-content:flex-end;">
            <a href="projects.php" class="btn btn-outline">Отмена</a>
            <button type="submit" name="save_draft" class="btn btn-outline">💾 Сохранить как черновик</button>
            <button type="submit" class="btn">📤 Отправить на проверку</button>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
