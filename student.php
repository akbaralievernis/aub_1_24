<?php
require_once 'bootstrap.php';

$id  = (int) ($_GET['id'] ?? 0);
$pdo = db();

$stmt = $pdo->prepare("SELECT u.*, sp.* FROM users u LEFT JOIN student_profiles sp ON u.id = sp.user_id WHERE u.id = ? AND u.role != 'admin'");
$stmt->execute(array($id));
$student = $stmt->fetch();

if (!$student) {
    flash_set('error', 'Студент не найден.');
    redirect('students.php');
}

$isOwner = isLoggedIn() && currentUserId() === $id;

// Like logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'like') {
    if (isLoggedIn() && !$isOwner && csrf_validate($_POST['csrf_token'] ?? '')) {
        $fromId = currentUserId();
        $check  = $pdo->prepare("SELECT id FROM student_likes WHERE from_user_id=? AND to_user_id=?");
        $check->execute(array($fromId, $id));
        if ($check->fetch()) {
            $pdo->prepare("DELETE FROM student_likes WHERE from_user_id=? AND to_user_id=?")->execute(array($fromId, $id));
        } else {
            $pdo->prepare("INSERT IGNORE INTO student_likes (from_user_id, to_user_id) VALUES (?,?)")->execute(array($fromId, $id));
        }
    }
    redirect('student.php?id=' . $id);
}

// Count likes
$likeStmt = $pdo->prepare("SELECT COUNT(*) FROM student_likes WHERE to_user_id=?");
$likeStmt->execute(array($id));
$likeCount = (int) $likeStmt->fetchColumn();

$myLike = false;
if (isLoggedIn() && !$isOwner) {
    $lc = $pdo->prepare("SELECT 1 FROM student_likes WHERE from_user_id=? AND to_user_id=?");
    $lc->execute(array(currentUserId(), $id));
    $myLike = (bool) $lc->fetchColumn();
}

// Portfolio — public projects
$projStmt = $pdo->prepare("SELECT p.*, s.name AS subject_name FROM projects p LEFT JOIN subjects s ON s.id=p.subject_id WHERE p.user_id=? AND p.is_public=1 AND p.status IN ('submitted','reviewing','approved') ORDER BY p.created_at DESC LIMIT 6");
$projStmt->execute(array($id));
$portfolio = $projStmt->fetchAll();

// Approved project count & grade avg
$statsStmt = $pdo->prepare("SELECT COUNT(*) as cnt, COUNT(grade) as graded FROM projects WHERE user_id=? AND is_public=1");
$statsStmt->execute(array($id));
$pStats = $statsStmt->fetch();

// Online status
$isOnline = false;
if (!empty($student['last_seen'])) {
    $isOnline = (time() - strtotime($student['last_seen'])) < 300; // 5 min
}

$avatar = $student['avatar_path'] ?: 'https://ui-avatars.com/api/?name='.urlencode($student['full_name']).'&background=e50914&color=fff&size=300';

// AI Analysis Logic
$aiAnalysis = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ai_analyze_profile') {
    if (csrf_validate($_POST['csrf_token'] ?? '')) {
        require_once 'includes/ai_service.php';
        
        $studentData = "Имя: {$student['full_name']}\n";
        $studentData .= "Роль: {$student['role']}\n";
        $studentData .= "Специальность: {$student['specialty']}\n";
        $studentData .= "Навыки: {$student['skills']}\n";
        $studentData .= "О себе: {$student['bio']}\n";
        $studentData .= "Всего проектов: {$pStats['cnt']}, Оцененных: {$pStats['graded']}\n";
        $studentData .= "Лайков: {$likeCount}\n";
        
        if ($isOwner) {
            $prompt = "Проанализируй твой профиль на основе данных:\n$studentData\n\nДай краткую оценку (3-4 предложения), выдели сильные стороны и посоветуй, в каком направлении тебе стоит развиваться дальше (какие навыки подтянуть, чего не хватает). Пиши в дружелюбном, наставляющем стиле, обращайся ко мне (пользователю) на 'ты'.";
        } else {
            $prompt = "Проанализируй профиль студента по имени {$student['full_name']} на основе данных:\n$studentData\n\nДай краткую оценку (3-4 предложения), выдели его сильные стороны и посоветуй, в каком направлении ему стоит развиваться дальше (какие навыки подтянуть, чего не хватает). Пиши в дружелюбном, наставляющем стиле. Рассказывай о студенте в третьем лице (он/она).";
        }
        
        $systemPrompt = "Ты - опытный IT-наставник и карьерный консультант из Кремниевой Долины.";
        
        $aiAnalysis = callOpenAI($prompt, $systemPrompt);
        $aiAnalysis = nl2br(htmlspecialchars($aiAnalysis));
        // Replace bold tags
        $aiAnalysis = preg_replace('/\*\*(.*?)\*\*/s', '<strong>$1</strong>', $aiAnalysis);
    }
}

include 'includes/header.php';
?>

<style>
.profile-hero {
    background: linear-gradient(135deg, rgba(255,255,255,0.9), rgba(255,248,248,0.95));
    border: 1px solid rgba(229,9,20,0.08);
    border-radius: 28px;
    padding: 48px 40px;
    margin-bottom: 32px;
    display: flex;
    gap: 40px;
    flex-wrap: wrap;
    align-items: center;
    position: relative;
    overflow: hidden;
}
.profile-hero::before {
    content: '';
    position: absolute;
    top: -40%;
    right: -10%;
    width: 500px;
    height: 500px;
    background: radial-gradient(circle, rgba(229,9,20,0.04), transparent 60%);
    pointer-events: none;
}
.profile-avatar-wrap {
    position: relative;
    flex-shrink: 0;
}
.profile-avatar {
    width: 160px;
    height: 160px;
    border-radius: 28px;
    object-fit: cover;
    border: 4px solid white;
    box-shadow: 0 16px 40px rgba(229,9,20,0.15);
    display: block;
}
.online-dot {
    position: absolute;
    bottom: 8px;
    right: 8px;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    border: 3px solid white;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}
.online-dot.online  { background: #10b981; }
.online-dot.offline { background: #9ca3af; }
.profile-name {
    font-size: 34px;
    font-weight: 900;
    background: linear-gradient(135deg, var(--text-main), var(--primary));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 6px;
    line-height: 1.2;
}
.profile-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin: 12px 0 20px;
}
.profile-badge {
    padding: 4px 14px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
}
.profile-stats-row {
    display: flex;
    gap: 24px;
    margin-bottom: 24px;
    flex-wrap: wrap;
}
.pstat {
    text-align: center;
}
.pstat-num   { font-size: 26px; font-weight: 900; color: var(--primary); }
.pstat-label { font-size: 12px; color: var(--text-muted); font-weight: 500; }
.social-links {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
.social-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s;
    border: 1px solid rgba(0,0,0,0.08);
    background: white;
    color: var(--text-main);
}
.social-link:hover {
    border-color: var(--primary);
    color: var(--primary);
    transform: translateY(-2px);
}
.like-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 22px;
    border-radius: 14px;
    font-size: 15px;
    font-weight: 700;
    border: 2px solid;
    cursor: pointer;
    transition: all 0.2s;
    font-family: inherit;
}
.like-btn.liked {
    background: rgba(229,9,20,0.08);
    border-color: rgba(229,9,20,0.3);
    color: var(--primary);
}
.like-btn.not-liked {
    background: white;
    border-color: rgba(0,0,0,0.1);
    color: var(--text-muted);
}
.like-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(229,9,20,0.15);
}
.portfolio-card {
    background: rgba(255,255,255,0.78);
    border: 1px solid rgba(255,255,255,0.5);
    border-radius: 18px;
    padding: 22px;
    transition: all 0.3s;
    text-decoration: none;
    color: inherit;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.portfolio-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 40px rgba(229,9,20,0.1);
    border-color: rgba(229,9,20,0.15);
    color: inherit;
}
.info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 32px;
}
@media (max-width: 700px) {
    .info-grid { grid-template-columns: 1fr; }
    .profile-hero { padding: 28px 20px; }
}

[data-theme="dark"] .profile-hero {
    background: linear-gradient(135deg, rgba(30,30,40,0.9), rgba(20,20,30,0.95));
    border-color: rgba(255,255,255,0.05);
}
[data-theme="dark"] .profile-hero::before {
    background: radial-gradient(circle, rgba(229,9,20,0.1), transparent 60%);
}
[data-theme="dark"] .profile-avatar {
    border-color: var(--surface-2);
    box-shadow: 0 16px 40px rgba(0,0,0,0.5);
}
[data-theme="dark"] .online-dot {
    border-color: var(--surface-2);
}
[data-theme="dark"] .social-link, 
[data-theme="dark"] .like-btn.not-liked {
    background: var(--surface-2);
    border-color: var(--border);
    color: var(--text);
}
[data-theme="dark"] .portfolio-card {
    background: var(--surface-2);
    border-color: var(--border);
}
[data-theme="dark"] .profile-badge[style*="background:rgba(0,0,0,0.04)"] {
    background: rgba(255,255,255,0.1) !important;
    color: var(--text-muted) !important;
}
</style>

<!-- Profile Hero -->
<div class="profile-hero">
    <div class="profile-avatar-wrap">
        <img src="<?= e($avatar) ?>" class="profile-avatar" alt="Фото <?= e($student['full_name']) ?>">
        <span class="online-dot <?= $isOnline ? 'online' : 'offline' ?>" title="<?= $isOnline ? 'Онлайн' : 'Не в сети' ?>"></span>
    </div>

    <div style="flex:1;min-width:260px;">
        <div style="font-size:13px;color:var(--text-muted);font-weight:600;margin-bottom:4px;">
            <?= $isOnline ? '🟢 Сейчас онлайн' : '⚪ Последний визит: '.(!empty($student['last_seen']) ? time_ago($student['last_seen']) : 'Неизвестно') ?>
        </div>
        <h1 class="profile-name"><?= e($student['full_name']) ?></h1>
        <?php if (!empty($student['specialty'])): ?>
            <div style="color:var(--text-muted);font-size:15px;margin-bottom:10px;">💼 <?= e($student['specialty']) ?></div>
        <?php endif; ?>

        <div class="profile-badges">
            <span class="profile-badge" style="background:rgba(229,9,20,0.1);color:var(--primary);">АУБ-1-24</span>
            <span class="profile-badge" style="background:rgba(59,130,246,0.1);color:#3b82f6;">
                <?= $student['role'] === 'teacher' ? '👩‍🏫 Учитель' : '🎓 Студент' ?>
            </span>
            <?php if (!empty($student['skills'])): ?>
                <?php foreach (array_slice(explode(',', $student['skills']), 0, 3) as $skill): ?>
                    <span class="profile-badge" style="background:rgba(0,0,0,0.04);color:var(--text-muted);">
                        <?= e(trim($skill)) ?>
                    </span>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Stats row -->
        <div class="profile-stats-row">
            <div class="pstat">
                <div class="pstat-num"><?= (int)($pStats['cnt'] ?? 0) ?></div>
                <div class="pstat-label">Проектов</div>
            </div>
            <div class="pstat">
                <div class="pstat-num"><?= $likeCount ?></div>
                <div class="pstat-label">Лайков</div>
            </div>
            <div class="pstat">
                <div class="pstat-num"><?= (int)($pStats['graded'] ?? 0) ?></div>
                <div class="pstat-label">Оценено</div>
            </div>
        </div>

        <!-- Social links -->
        <div class="social-links" style="margin-bottom:20px;">
            <?php if (!empty($student['github_url'])): ?>
                <a href="<?= e($student['github_url']) ?>" class="social-link" target="_blank">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 0C5.37 0 0 5.37 0 12c0 5.31 3.435 9.795 8.205 11.385.6.105.825-.255.825-.57 0-.285-.015-1.23-.015-2.235-3.015.555-3.795-.735-4.035-1.41-.135-.345-.72-1.41-1.23-1.695-.42-.225-1.02-.78-.015-.795.945-.015 1.62.87 1.845 1.23 1.08 1.815 2.805 1.305 3.495.99.105-.78.42-1.305.765-1.605-2.67-.3-5.46-1.335-5.46-5.925 0-1.305.465-2.385 1.23-3.225-.12-.3-.54-1.53.12-3.18 0 0 1.005-.315 3.3 1.23.96-.27 1.98-.405 3-.405s2.04.135 3 .405c2.295-1.56 3.3-1.23 3.3-1.23.66 1.65.24 2.88.12 3.18.765.84 1.23 1.905 1.23 3.225 0 4.605-2.805 5.625-5.475 5.925.435.375.81 1.095.81 2.22 0 1.605-.015 2.895-.015 3.3 0 .315.225.69.825.57A12.02 12.02 0 0024 12c0-6.63-5.37-12-12-12z"/></svg>
                    GitHub
                </a>
            <?php endif; ?>
            <?php if (!empty($student['telegram'])): ?>
                <a href="https://t.me/<?= e(ltrim($student['telegram'], '@')) ?>" class="social-link" target="_blank">
                    ✈️ Telegram
                </a>
            <?php endif; ?>
            <?php if (!empty($student['linkedin_url'])): ?>
                <a href="<?= e($student['linkedin_url']) ?>" class="social-link" target="_blank">
                    💼 LinkedIn
                </a>
            <?php endif; ?>
            <?php if ($student['is_email_public'] || isLoggedIn()): ?>
                <a href="mailto:<?= e($student['email']) ?>" class="social-link">
                    ✉️ Написать
                </a>
            <?php endif; ?>
        </div>

        <!-- Like & Edit buttons -->
        <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:center; justify-content:flex-start;">
            <?php if (isLoggedIn() && !$isOwner): ?>
                <form method="POST" action="student.php?id=<?= $id ?>" style="display:inline;">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="like">
                    <button class="like-btn <?= $myLike ? 'liked' : 'not-liked' ?>" type="submit">
                        <?= $myLike ? '❤️' : '🤍' ?> <?= $myLike ? 'Убрать лайк' : 'Поставить лайк' ?> (<?= $likeCount ?>)
                    </button>
                </form>
            <?php elseif (!isLoggedIn()): ?>
                <span style="color:var(--text-muted);font-size:13px;align-self:center;">❤️ <?= $likeCount ?> лайков</span>
            <?php else: ?>
                <span style="color:var(--text-muted);font-size:13px;align-self:center;">❤️ <?= $likeCount ?> лайков на вашем профиле</span>
            <?php endif; ?>

            <?php if ($isOwner): ?>
                <a href="profile.php" class="btn btn-small btn-outline">✏️ Редактировать профиль</a>
            <?php endif; ?>
            
            <?php if (isLoggedIn() && (isAdmin() || isTeacher() || $isOwner)): ?>
                <form method="POST" style="display:inline;" onsubmit="this.querySelector('button').innerHTML = '⏳ Анализируем...';">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="ai_analyze_profile">
                    <button class="btn btn-small" style="background: linear-gradient(135deg, #7928ca, #ff007f); color: white; border: none;" type="submit">
                        ✨ ИИ-Анализ профиля
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($aiAnalysis): ?>
<div style="background: linear-gradient(135deg, rgba(121, 40, 202, 0.05), rgba(255, 0, 127, 0.05)); border: 1px solid rgba(121, 40, 202, 0.2); border-radius: 20px; padding: 24px; margin-bottom: 32px; box-shadow: 0 10px 30px rgba(121, 40, 202, 0.1);">
    <h3 style="margin-top:0; color: #7928ca; display: flex; align-items: center; gap: 8px;">
        <span style="font-size:24px;">🤖</span> Анализ профиля от ИИ-Наставника
    </h3>
    <div style="font-size: 15px; line-height: 1.6; color: var(--text);">
        <?= $aiAnalysis ?>
    </div>
</div>
<?php endif; ?>

<!-- Info + Bio -->
<div class="info-grid">
    <div class="glass-panel" style="padding:28px;border-radius:20px;">
        <h3 style="font-size:16px;font-weight:700;margin-bottom:16px;display:flex;align-items:center;gap:8px;">
            📋 О себе
        </h3>
        <p style="color:var(--text-muted);line-height:1.8;font-size:14px;">
            <?= e($student['bio'] ?: 'Этот студент ещё не заполнил информацию о себе.') ?>
        </p>
    </div>

    <div class="glass-panel" style="padding:28px;border-radius:20px;">
        <h3 style="font-size:16px;font-weight:700;margin-bottom:16px;display:flex;align-items:center;gap:8px;">
            🛠 Навыки и технологии
        </h3>
        <?php if (!empty($student['skills'])): ?>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                <?php foreach (explode(',', $student['skills']) as $skill): ?>
                    <span style="background:rgba(229,9,20,0.07);color:var(--primary);padding:5px 14px;border-radius:20px;font-size:13px;font-weight:600;">
                        <?= e(trim($skill)) ?>
                    </span>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="color:var(--text-muted);font-size:14px;">Навыки не указаны.</p>
        <?php endif; ?>

        <?php if (!empty($student['extra_text'])): ?>
            <hr style="margin:16px 0;border-color:rgba(0,0,0,0.06);">
            <p style="font-size:14px;color:var(--text-muted);"><?= e($student['extra_text']) ?></p>
        <?php endif; ?>
    </div>
</div>

<!-- Portfolio -->
<?php if (!empty($portfolio)): ?>
<div class="section-header">
    <h2 class="section-title">📁 Портфолио</h2>
    <?php if ($isOwner): ?>
        <a href="projects.php" class="btn btn-small btn-outline">Управлять проектами →</a>
    <?php endif; ?>
</div>
<div class="cards-grid" style="grid-template-columns:repeat(auto-fill,minmax(280px,1fr));margin-bottom:40px;">
    <?php foreach ($portfolio as $proj): ?>
    <a href="project_view.php?id=<?= $proj['id'] ?>" class="portfolio-card">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
            <span style="font-size:28px;">
                <?php
                $ext = strtolower(pathinfo($proj['file_original_name'] ?? '', PATHINFO_EXTENSION));
                $icons = array('pdf'=>'📄','doc'=>'📝','docx'=>'📝','zip'=>'📦','rar'=>'📦','py'=>'🐍','js'=>'🟨','php'=>'🐘','html'=>'🌐');
                echo isset($icons[$ext]) ? $icons[$ext] : '📁';
                ?>
            </span>
            <?= project_status_badge($proj['status']) ?>
        </div>
        <h3 style="font-size:15px;font-weight:700;margin:0;"><?= e($proj['title']) ?></h3>
        <?php if ($proj['subject_name']): ?>
            <div style="font-size:12px;color:var(--text-muted);">📚 <?= e($proj['subject_name']) ?></div>
        <?php endif; ?>
        <?php if ($proj['description']): ?>
            <p style="font-size:13px;color:var(--text-muted);margin:0;line-height:1.5;"><?= e(mb_substr($proj['description'], 0, 90)) ?>...</p>
        <?php endif; ?>
        <?php if ($proj['grade']): ?>
            <div style="font-size:13px;color:#f59e0b;font-weight:700;">⭐ <?= e($proj['grade']) ?></div>
        <?php endif; ?>
        <div style="font-size:12px;color:var(--text-muted);margin-top:auto;"><?= time_ago($proj['created_at']) ?></div>
    </a>
    <?php endforeach; ?>
    <?php if ($isOwner): ?>
    <a href="add_project.php" class="portfolio-card" style="border:2px dashed rgba(229,9,20,0.2);align-items:center;justify-content:center;min-height:140px;">
        <div style="text-align:center;color:var(--text-muted);">
            <div style="font-size:32px;margin-bottom:8px;">+</div>
            <div style="font-weight:600;font-size:14px;">Добавить проект</div>
        </div>
    </a>
    <?php endif; ?>
</div>
<?php elseif ($isOwner): ?>
<div class="glass-panel" style="text-align:center;padding:48px 40px;margin-bottom:32px;border:2px dashed rgba(229,9,20,0.15);">
    <div style="font-size:56px;margin-bottom:12px;">📁</div>
    <h3 style="font-weight:700;margin-bottom:8px;">Портфолио пустое</h3>
    <p style="color:var(--text-muted);margin-bottom:20px;">Загрузите свои проекты — учителя и однокурсники смогут их увидеть!</p>
    <a href="add_project.php" class="btn">+ Загрузить первый проект</a>
</div>
<?php endif; ?>

<!-- Video -->
<?php if (!empty($student['video_url'])): ?>
<div class="section-header">
    <h2 class="section-title">🎬 Видео студента</h2>
</div>
<div class="glass-panel" style="padding:4px;border-radius:20px;overflow:hidden;margin-bottom:32px;">
    <div class="videoWrap">
        <iframe src="<?= e(str_replace('watch?v=', 'embed/', $student['video_url'])) ?>" frameborder="0" allowfullscreen></iframe>
    </div>
</div>
<?php endif; ?>

<!-- Photo -->
<?php if (!empty($student['photo_path'])): ?>
<div class="section-header">
    <h2 class="section-title">📷 Фото</h2>
</div>
<div class="glass-panel" style="padding:4px;border-radius:20px;overflow:hidden;margin-bottom:32px;text-align:center;">
    <img src="<?= e($student['photo_path']) ?>" class="bigPhoto" alt="Фото студента" style="max-width:100%;border-radius:18px;">
</div>
<?php endif; ?>

<div style="margin-bottom:40px;">
    <a href="students.php" class="btn btn-outline">← Все студенты</a>
</div>

<?php include 'includes/footer.php'; ?>
