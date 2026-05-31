<?php
require_once 'bootstrap.php';
requireAuth();

$pdo    = db();
$userId = currentUserId();

// Load active assignments
$stmt = $pdo->prepare("
    SELECT a.*, 
           u.full_name AS teacher_name,
           s.name AS subject_name,
           sub.id AS submission_id,
           sub.status AS sub_status,
           sub.grade AS sub_grade,
           sub.teacher_comment AS sub_comment,
           sub.submitted_at AS sub_date
    FROM assignments a
    JOIN users u ON a.teacher_id = u.id
    LEFT JOIN subjects s ON a.subject_id = s.id
    LEFT JOIN assignment_submissions sub ON sub.assignment_id = a.id AND sub.student_id = ?
    WHERE a.is_active = 1
    ORDER BY a.deadline ASC, a.created_at DESC
");
$stmt->execute([$userId]);
$assignments = $stmt->fetchAll();

include 'includes/header.php';
$ok  = flash_get('success');
$err = flash_get('error');
?>

<style>
.assignment-card {
    background: rgba(255,255,255,0.75);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,0.5);
    border-radius: 20px;
    padding: 28px;
    transition: all 0.3s;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.assignment-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 40px rgba(229,9,20,0.09);
}
.assignment-card.deadline-near { border-left: 4px solid #f59e0b; }
.assignment-card.deadline-past { border-left: 4px solid #ef4444; opacity: 0.85; }
.assignment-card.submitted     { border-left: 4px solid #10b981; }
.deadline-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}
.submit-modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.4);
    backdrop-filter: blur(4px);
    z-index: 5000;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.submit-modal.open { display: flex; }
.submit-modal-box {
    background: white;
    border-radius: 24px;
    padding: 40px;
    max-width: 580px;
    width: 100%;
    box-shadow: 0 24px 80px rgba(0,0,0,0.2);
    animation: modal-in 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}
@keyframes modal-in {
    from { transform: scale(0.9); opacity: 0; }
    to   { transform: scale(1); opacity: 1; }
}
</style>

<?php if ($ok): ?><div class="msg ok" style="margin-bottom:20px;"><?= e($ok) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg error" style="margin-bottom:20px;"><?= e($err) ?></div><?php endif; ?>

<div class="section-header">
    <div>
        <h2 class="section-title">📋 Задания</h2>
        <p style="color:var(--text-muted);margin-top:8px;">Задания от учителей — сдавайте работы прямо здесь</p>
    </div>
    <a href="projects.php" class="btn btn-small btn-outline">📁 Мои проекты</a>
</div>

<?php if (empty($assignments)): ?>
    <div class="glass-panel" style="text-align:center;padding:80px 40px;margin-bottom:40px;">
        <div style="font-size:72px;margin-bottom:20px;">📋</div>
        <h3 style="font-size:22px;font-weight:700;margin-bottom:8px;">Заданий пока нет</h3>
        <p style="color:var(--text-muted);">Учитель ещё не добавил задания. Проверьте позже.</p>
    </div>
<?php else: ?>
    <div class="cards-grid" style="grid-template-columns:repeat(auto-fill,minmax(340px,1fr));">
    <?php foreach ($assignments as $a):
        $now      = time();
        $deadline = $a['deadline'] ? strtotime($a['deadline']) : null;
        $isLate   = $deadline && $now > $deadline;
        $nearDeadline = $deadline && ($deadline - $now) < 86400 * 2 && !$isLate;
        $isSubmitted = !empty($a['submission_id']);

        $cardClass = 'assignment-card';
        if ($isSubmitted) $cardClass .= ' submitted';
        elseif ($isLate) $cardClass .= ' deadline-past';
        elseif ($nearDeadline) $cardClass .= ' deadline-near';
    ?>
        <div class="<?= $cardClass ?>">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;flex-wrap:wrap;">
                <h3 style="font-size:18px;font-weight:700;margin:0;flex:1;"><?= e($a['title']) ?></h3>
                <?php if ($isSubmitted): ?>
                    <?php if ($a['sub_status'] === 'graded'): ?>
                        <span style="background:rgba(16,185,129,0.1);color:#10b981;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:700;">✅ Оценено</span>
                    <?php else: ?>
                        <span style="background:rgba(245,158,11,0.1);color:#f59e0b;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:700;">📤 Сдано</span>
                    <?php endif; ?>
                <?php elseif ($isLate): ?>
                    <span style="background:rgba(239,68,68,0.1);color:#ef4444;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:700;">⏰ Просрочено</span>
                <?php else: ?>
                    <span style="background:rgba(59,130,246,0.1);color:#3b82f6;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:700;">🔵 Активно</span>
                <?php endif; ?>
            </div>

            <div style="font-size:14px;color:var(--text-muted);display:flex;flex-wrap:wrap;gap:10px;">
                <span>👩‍🏫 <?= e($a['teacher_name']) ?></span>
                <?php if ($a['subject_name']): ?><span>📚 <?= e($a['subject_name']) ?></span><?php endif; ?>
                <span>⭐ Макс. <?= (int)$a['max_grade'] ?> баллов</span>
            </div>

            <p style="font-size:14px;color:var(--text-muted);margin:0;line-height:1.6;"><?= e(mb_substr($a['description'], 0, 200)) ?><?= mb_strlen($a['description']) > 200 ? '...' : '' ?></p>

            <?php if ($a['deadline']): ?>
                <div>
                    <span class="deadline-badge" style="background:<?= $isLate ? 'rgba(239,68,68,0.1)' : ($nearDeadline ? 'rgba(245,158,11,0.1)' : 'rgba(0,0,0,0.04)') ?>;color:<?= $isLate ? '#ef4444' : ($nearDeadline ? '#f59e0b' : 'var(--text-muted)') ?>;">
                        ⏰ Дедлайн: <?= date('d.m.Y H:i', strtotime($a['deadline'])) ?>
                    </span>
                </div>
            <?php endif; ?>

            <?php if ($isSubmitted && $a['sub_grade']): ?>
                <div style="background:rgba(16,185,129,0.08);border:1px solid rgba(16,185,129,0.2);border-radius:12px;padding:12px 16px;">
                    <strong>⭐ Ваша оценка: <?= e($a['sub_grade']) ?></strong>
                    <?php if ($a['sub_comment']): ?>
                        <p style="font-size:13px;color:var(--text-muted);margin:6px 0 0;">💬 <?= e($a['sub_comment']) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:4px;">
                <?php if ($a['file_path']): ?>
                    <a href="<?= e($a['file_path']) ?>" class="btn btn-small btn-outline" download>📥 Скачать задание</a>
                <?php endif; ?>
                <?php if (!$isSubmitted): ?>
                    <button onclick="openSubmitModal(<?= $a['id'] ?>, '<?= e(addslashes($a['title'])) ?>')"
                            class="btn btn-small" <?= $isLate ? 'style="opacity:0.6;"' : '' ?>>
                        📤 Сдать работу
                    </button>
                <?php else: ?>
                    <span style="font-size:13px;color:var(--text-muted);align-self:center;">
                        Сдано: <?= date('d.m.Y', strtotime($a['sub_date'])) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Submit Modal -->
<div class="submit-modal" id="submitModal">
    <div class="submit-modal-box">
        <h3 id="modalTitle" style="font-size:20px;font-weight:700;margin-bottom:8px;">Сдать работу</h3>
        <p style="color:var(--text-muted);margin-bottom:24px;font-size:14px;">Прикрепите файл или выберите проект из ваших проектов</p>

        <form method="POST" action="submit_assignment.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="assignment_id" id="modalAssignmentId">

            <?php
            $myProjects = $pdo->prepare("SELECT id, title FROM projects WHERE user_id=? AND status='approved' ORDER BY created_at DESC");
            $myProjects->execute([$userId]);
            $myProjList = $myProjects->fetchAll();
            ?>
            <?php if ($myProjList): ?>
            <div class="form-group" style="margin-bottom:16px;">
                <label>📁 Выбрать из моих проектов (необязательно)</label>
                <select name="project_id">
                    <option value="">— Не выбрано —</option>
                    <?php foreach ($myProjList as $mp): ?>
                        <option value="<?= $mp['id'] ?>"><?= e($mp['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="form-group" style="margin-bottom:16px;">
                <label>📎 Прикрепить файл (любой формат, макс. 50МБ)</label>
                <div class="file-upload-wrapper">
                    <input type="file" name="submission_file">
                </div>
            </div>

            <div class="form-group" style="margin-bottom:24px;">
                <label>💬 Комментарий к работе (необязательно)</label>
                <textarea name="comment" rows="3" placeholder="Что особенного в вашей работе?"></textarea>
            </div>

            <div style="display:flex;gap:12px;justify-content:flex-end;">
                <button type="button" onclick="closeSubmitModal()" class="btn btn-outline">Отмена</button>
                <button type="submit" class="btn">📤 Отправить</button>
            </div>
        </form>
    </div>
</div>

<script>
function openSubmitModal(id, title) {
    document.getElementById('modalAssignmentId').value = id;
    document.getElementById('modalTitle').textContent = '📤 Сдать: ' + title;
    document.getElementById('submitModal').classList.add('open');
}
function closeSubmitModal() {
    document.getElementById('submitModal').classList.remove('open');
}
document.getElementById('submitModal').addEventListener('click', function(e) {
    if (e.target === this) closeSubmitModal();
});
</script>

<?php include 'includes/footer.php'; ?>
