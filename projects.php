<?php
require_once 'bootstrap.php';
requireAuth();

$pdo    = db();
$userId = currentUserId();

// Handle DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (csrf_validate($_POST['csrf_token'] ?? '')) {
        $pid = (int)($_POST['project_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT file_path FROM projects WHERE id = ? AND user_id = ?");
        $stmt->execute([$pid, $userId]);
        $proj = $stmt->fetch();
        if ($proj) {
            if ($proj['file_path'] && file_exists($proj['file_path'])) @unlink($proj['file_path']);
            $pdo->prepare("DELETE FROM projects WHERE id = ? AND user_id = ?")->execute([$pid, $userId]);
            flash_set('success', 'Проект удалён.');
        }
    }
    redirect('projects.php');
}

// Handle SUBMIT (change draft -> submitted)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit') {
    if (csrf_validate($_POST['csrf_token'] ?? '')) {
        $pid = (int) ($_POST['project_id'] ?? 0);

        // Берём название ДО апдейта, чтобы потом одним INSERT сходить за всеми preposed-ами
        $projRow = db_first("SELECT title FROM projects WHERE id = ? AND user_id = ?", [$pid, $userId]);

        if ($projRow) {
            db_query(
                "UPDATE projects SET status = 'submitted', submitted_at = NOW() WHERE id = ? AND user_id = ?",
                [$pid, $userId]
            );

            $teachers = db_all("SELECT id FROM users WHERE role IN ('teacher', 'admin')");
            foreach ($teachers as $t) {
                notify(
                    (int) $t['id'],
                    'submission',
                    'Новая работа на проверке',
                    'Студент сдал проект: ' . $projRow['title'],
                    'teacher_reviews.php',
                );
            }
            flash_set('success', 'Проект отправлен на проверку!');
        } else {
            flash_set('error', 'Проект не найден.');
        }
    }
    redirect('projects.php');
}

// Load user's projects
$stmt = $pdo->prepare("SELECT p.*, s.name AS subject_name FROM projects p 
                        LEFT JOIN subjects s ON p.subject_id = s.id
                        WHERE p.user_id = ? ORDER BY p.created_at DESC");
$stmt->execute([$userId]);
$projects = $stmt->fetchAll();

// Load subjects for form
$subjects = $pdo->query("SELECT * FROM subjects ORDER BY name ASC")->fetchAll();

include 'includes/header.php';
$ok  = flash_get('success');
$err = flash_get('error');
?>

<?php /* стили в /assets/css/components.css (.proj-card, .empty-state и т.д.) */ ?>
<?php if ($ok): ?><div class="msg ok"><i class="fi fi-rr-check"></i><span><?= e($ok) ?></span></div><?php endif; ?>
<?php if ($err): ?><div class="msg error"><i class="fi fi-rr-exclamation"></i><span><?= e($err) ?></span></div><?php endif; ?>

<div class="projects-header">
    <div>
        <h2 class="section-title">📁 <?= __('projects_my_projects') ?></h2>
        <p style="color:var(--text-muted);margin-top:8px;"><?= __('projects_upload_desc') ?></p>
    </div>
    <a href="add_project.php" class="btn"><?= __('projects_upload_btn') ?></a>
</div>

<?php if (empty($projects)): ?>
    <div class="empty-state glass-panel">
        <div class="big-icon">📂</div>
        <h3><?= __('projects_empty_title') ?></h3>
        <p><?= __('projects_empty_desc') ?></p>
        <a href="add_project.php" class="btn" style="margin-top:24px;"><?= __('projects_add_first') ?></a>
    </div>
<?php else: ?>
    <div class="cards-grid" style="grid-template-columns:repeat(auto-fill,minmax(320px,1fr));">
        <?php foreach ($projects as $proj): ?>
            <div class="proj-card">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
                    <a href="project_view.php?id=<?= $proj['id'] ?>" class="proj-title"><?= e($proj['title']) ?></a>
                    <?= project_status_badge($proj['status']) ?>
                </div>

                <?php if ($proj['description']): ?>
                    <p style="font-size:14px;color:var(--text-muted);margin:0;"><?= e(mb_substr($proj['description'], 0, 120)) ?>...</p>
                <?php endif; ?>

                <div class="proj-meta">
                    <?php if ($proj['subject_name']): ?>
                        <span>📚 <?= e($proj['subject_name']) ?></span>
                    <?php endif; ?>
                    <?php if ($proj['file_original_name']): ?>
                        <span>📎 <?= e($proj['file_original_name']) ?></span>
                    <?php endif; ?>
                    <?php if ($proj['link_url']): ?>
                        <a href="<?= e($proj['link_url']) ?>" target="_blank" style="color:var(--primary);">🔗 <?= __('projects_link') ?></a>
                    <?php endif; ?>
                    <span>🕐 <?= time_ago($proj['created_at']) ?></span>
                </div>

                <?php if ($proj['grade']): ?>
                    <div><span class="grade-badge">⭐ <?= e($proj['grade']) ?></span></div>
                <?php endif; ?>

                <?php if ($proj['teacher_comment']): ?>
                    <div class="teacher-comment">
                        <strong>💬 <?= __('projects_teacher_comment') ?></strong><br>
                        <?= e($proj['teacher_comment']) ?>
                    </div>
                <?php endif; ?>

                <div class="proj-actions">
                    <a href="project_view.php?id=<?= $proj['id'] ?>" class="btn btn-small btn-outline">👁 <?= __('projects_view') ?></a>
                    <?php if ($proj['status'] === 'draft'): ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('<?= __('projects_confirm_submit') ?>')">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="submit">
                            <input type="hidden" name="project_id" value="<?= $proj['id'] ?>">
                            <button class="btn btn-small">📤 <?= __('projects_submit_btn') ?></button>
                        </form>
                    <?php endif; ?>
                    <?php if (in_array($proj['status'], ['draft', 'rejected'])): ?>
                        <a href="add_project.php?edit=<?= $proj['id'] ?>" class="btn btn-small btn-outline">✏️ <?= __('projects_edit') ?></a>
                    <?php endif; ?>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('<?= __('projects_confirm_delete') ?>')">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="project_id" value="<?= $proj['id'] ?>">
                        <button class="btn btn-small btn-danger">🗑</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
