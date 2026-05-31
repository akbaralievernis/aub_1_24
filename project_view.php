<?php
require_once 'bootstrap.php';

$pdo  = db();
$id   = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT p.*, u.full_name AS student_name, s.name AS subject_name, sp.avatar_path
    FROM projects p
    JOIN users u ON u.id = p.user_id
    LEFT JOIN subjects s ON s.id = p.subject_id
    LEFT JOIN student_profiles sp ON sp.user_id = u.id
    WHERE p.id = ?");
$stmt->execute([$id]);
$proj = $stmt->fetch();

if (!$proj) { flash_set('error', 'Проект не найден.'); redirect('index.php'); }
if (!$proj['is_public'] && currentUserId() !== (int)$proj['user_id'] && !isTeacher()) {
    flash_set('error', 'Этот проект закрыт.'); redirect('index.php');
}

// Increment view count
if (currentUserId() !== (int)$proj['user_id']) {
    $pdo->prepare("UPDATE projects SET views = views + 1 WHERE id=?")->execute([$id]);
}

$avatar = $proj['avatar_path'] ?: 'https://ui-avatars.com/api/?name='.urlencode($proj['student_name']).'&background=e50914&color=fff&size=200';

include 'includes/header.php';
?>

<div class="glass-panel" style="padding:40px;border-radius:24px;margin-bottom:32px;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:16px;margin-bottom:24px;">
        <div>
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;flex-wrap:wrap;">
                <?= project_status_badge($proj['status']) ?>
                <?php if ($proj['subject_name']): ?>
                    <span style="background:rgba(59,130,246,0.1);color:#3b82f6;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:600;">📚 <?= e($proj['subject_name']) ?></span>
                <?php endif; ?>
                <span style="color:var(--text-muted);font-size:13px;">👁 <?= (int)$proj['views'] ?> просмотров</span>
            </div>
            <h1 style="font-size:32px;font-weight:800;background:linear-gradient(135deg,var(--text-main),var(--primary));-webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:8px;"><?= e($proj['title']) ?></h1>
            <?php if ($proj['tags']): ?>
                <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;">
                    <?php foreach (explode(',', $proj['tags']) as $tag): ?>
                        <span style="background:rgba(0,0,0,0.05);padding:3px 10px;border-radius:12px;font-size:12px;font-weight:500;color:var(--text-muted);">#<?= e(trim($tag)) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <?php if ($proj['file_path']): ?>
                <a href="<?= e($proj['file_path']) ?>" class="btn btn-small" download>📥 Скачать (<?= e($proj['file_original_name'] ?? 'файл') ?>)</a>
            <?php endif; ?>
            <?php if ($proj['link_url']): ?>
                <a href="<?= e($proj['link_url']) ?>" class="btn btn-small btn-outline" target="_blank">🔗 Открыть ссылку</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Author -->
    <a href="student.php?id=<?= (int)$proj['user_id'] ?>" style="display:inline-flex;align-items:center;gap:12px;background:rgba(0,0,0,0.03);border-radius:14px;padding:10px 16px;text-decoration:none;color:inherit;margin-bottom:24px;">
        <img src="<?= e($avatar) ?>" style="width:40px;height:40px;border-radius:12px;object-fit:cover;" alt="avatar">
        <div>
            <div style="font-weight:700;font-size:14px;"><?= e($proj['student_name']) ?></div>
            <div style="font-size:12px;color:var(--text-muted);">Автор проекта · <?= time_ago($proj['created_at']) ?></div>
        </div>
    </a>

    <?php if ($proj['description']): ?>
    <div style="background:var(--surface-2);border-radius:16px;padding:24px;margin-bottom:24px;">
        <h3 style="font-size:16px;font-weight:700;margin-bottom:12px;">📝 Описание</h3>
        <div class="markdown-body" data-md><?= e($proj['description']) ?></div>
    </div>
    <?php endif; ?>

    <?php if ($proj['grade'] || $proj['teacher_comment']): ?>
    <div style="background:rgba(16,185,129,0.06);border:1px solid rgba(16,185,129,0.2);border-radius:16px;padding:24px;">
        <h3 style="font-size:16px;font-weight:700;margin-bottom:12px;">👩‍🏫 Отзыв учителя</h3>
        <?php if ($proj['grade']): ?>
            <div style="margin-bottom:10px;"><span style="background:linear-gradient(135deg,var(--primary),#ff4d6d);color:white;padding:6px 18px;border-radius:20px;font-weight:700;font-size:16px;">⭐ Оценка: <?= e($proj['grade']) ?></span></div>
        <?php endif; ?>
        <?php if ($proj['teacher_comment']): ?>
            <p style="color:var(--text-muted);line-height:1.7;"><?= e($proj['teacher_comment']) ?></p>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Teacher actions -->
<?php if (isTeacher() && $proj['status'] === 'submitted'): ?>
<div class="glass-panel" style="padding:28px;border-radius:20px;margin-bottom:32px;border:1px solid rgba(229,9,20,0.1);">
    <h3 style="margin-bottom:20px;font-weight:700;">⚙️ Действие учителя</h3>
    <form method="POST" action="teacher_reviews.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="grade_project">
        <input type="hidden" name="project_id" value="<?= $proj['id'] ?>">
        <div class="form-grid">
            <div class="form-group">
                <label>⭐ Оценка</label>
                <input type="text" name="grade" placeholder="85 или Отлично">
            </div>
            <div class="form-group">
                <label>📊 Статус</label>
                <select name="proj_status">
                    <option value="reviewing">🔍 Проверяется</option>
                    <option value="approved">✅ Принято</option>
                    <option value="rejected">❌ Отклонено</option>
                </select>
            </div>
            <div class="form-group" style="grid-column:1/-1;">
                <label>💬 Комментарий студенту</label>
                <textarea name="teacher_comment" rows="3" placeholder="Замечания и рекомендации..."></textarea>
            </div>
        </div>
        <button type="submit" class="btn" style="margin-top:12px;">💾 Сохранить оценку</button>
    </form>
</div>
<?php endif; ?>

<div style="display:flex;gap:12px;margin-bottom:40px;">
    <a href="javascript:history.back()" class="btn btn-outline">← Назад</a>
    <a href="student.php?id=<?= (int)$proj['user_id'] ?>" class="btn btn-outline">👤 Профиль автора</a>
    <?php if (isLoggedIn() && currentUserId() === (int)$proj['user_id']): ?>
        <a href="projects.php" class="btn btn-outline">📁 Мои проекты</a>
    <?php endif; ?>
</div>

<!-- Markdown rendering for project descriptions -->
<script src="https://cdn.jsdelivr.net/npm/marked@12.0.0/marked.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/dompurify@3.0.9/dist/purify.min.js" defer></script>
<script>
window.addEventListener('load', function () {
    if (!window.marked || !window.DOMPurify) return;
    document.querySelectorAll('[data-md]').forEach(function (el) {
        var raw  = el.textContent;
        var html = window.DOMPurify.sanitize(window.marked.parse(raw, { breaks: true, gfm: true }));
        el.innerHTML = html;
    });
});
</script>

<?php include 'includes/footer.php'; ?>
