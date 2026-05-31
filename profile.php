<?php
declare(strict_types=1);
require_once 'bootstrap.php';

$request = new Request();
$userId  = $request->int('id') ?: currentUserId();
if ($userId === 0) requireAuth();

$isMyProfile = ($userId === currentUserId());
$pdo = db();

// Handle Save Profile
if ($request->isPost() && $isMyProfile) {
    if (!csrf_validate($request->csrf())) {
        flash_set('error', 'CSRF ошибка.');
        redirect('/profile.php');
    }

    $fullName  = $request->string('full_name');
    $bio       = $request->string('bio');
    $skills    = $request->string('skills');
    $groupName = $request->string('group_name');
    $videoUrl  = $request->string('video_url');
    $isPublic  = $request->bool('is_email_public') ? 1 : 0;
    $newPass  = $request->string('password');

    // Avatar upload
    $avatarPath = db_value("SELECT avatar_path FROM student_profiles WHERE user_id = ?", [$userId]);
    if (isTeacher()) $avatarPath = db_value("SELECT avatar_path FROM teacher_profiles WHERE user_id = ?", [$userId]);
    
    if (!empty($_FILES['avatar']['name'])) {
        $up = upload_image('avatar');
        if ($up) $avatarPath = $up;
    }

    db_query("UPDATE users SET full_name = ? WHERE id = ?", [$fullName, $userId]);
    
    if ($newPass !== '') {
        if (strlen($newPass) < 10 || password_strength($newPass) < 3) {
            flash_set('error', 'Новый пароль слишком слабый (минимум 10 символов, заглавные, цифры, спецсимвол).');
            redirect('/profile.php?edit=1');
        }
        db_query("UPDATE users SET password_hash = ? WHERE id = ?", [password_hash($newPass, PASSWORD_DEFAULT), $userId]);
    }

    if (isTeacher()) {
        db_query(
            "INSERT INTO teacher_profiles (user_id, bio, avatar_path) 
             VALUES (?,?,?) 
             ON DUPLICATE KEY UPDATE bio=VALUES(bio), avatar_path=VALUES(avatar_path)",
            [$userId, $bio, $avatarPath]
        );
    } else {
        db_query(
            "INSERT INTO student_profiles (user_id, bio, skills, group_name, avatar_path, video_url, is_email_public) 
             VALUES (?,?,?,?,?,?,?) 
             ON DUPLICATE KEY UPDATE bio=VALUES(bio), skills=VALUES(skills), group_name=VALUES(group_name), avatar_path=VALUES(avatar_path), 
                                     video_url=VALUES(video_url), is_email_public=VALUES(is_email_public)",
            [$userId, $bio, $skills, $groupName, $avatarPath, $videoUrl, $isPublic]
        );
    }

    $_SESSION['full_name'] = $fullName;
    flash_set('success', '✅ Профиль обновлен!');
    redirect('/profile.php');
}

// Load User & Profile
$user = db_first("
    SELECT u.*, sp.bio, sp.skills, sp.group_name, sp.avatar_path, sp.video_url, sp.is_email_public, sp.points,
           tp.bio as teacher_bio, tp.avatar_path as teacher_avatar
    FROM users u
    LEFT JOIN student_profiles sp ON u.id = sp.user_id
    LEFT JOIN teacher_profiles tp ON u.id = tp.user_id
    WHERE u.id = ?
", [$userId]);

if ($user && $user['role'] === 'teacher') {
    $user['bio'] = $user['teacher_bio'];
    $user['avatar_path'] = $user['teacher_avatar'];
}

if (!$user) {
    flash_set('error', 'Пользователь не найден.');
    redirect('/dashboard.php');
}

// Load Projects for Portfolio
$projects = db_all("SELECT * FROM projects WHERE user_id = ? ORDER BY created_at DESC", [$userId]);

// Admin system stats
$adminStats = [];
if (isAdmin()) {
    $adminStats['users']    = db_value("SELECT COUNT(*) FROM users") ?: 0;
    $adminStats['students'] = db_value("SELECT COUNT(*) FROM users WHERE role='student'") ?: 0;
    $adminStats['teachers'] = db_value("SELECT COUNT(*) FROM users WHERE role='teacher'") ?: 0;
    $adminStats['projects'] = db_value("SELECT COUNT(*) FROM projects") ?: 0;
    $adminStats['messages'] = db_value("SELECT COUNT(*) FROM messages") ?: 0;
    $adminStats['online']   = db_value("SELECT COUNT(*) FROM users WHERE last_seen >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)") ?: 0;
    $adminStats['gallery']  = db_value("SELECT COUNT(*) FROM gallery_photos") ?: 0;
    $adminStats['premium']  = db_value("SELECT COUNT(*) FROM users WHERE is_premium=1") ?: 0;
}

// Load Assignments/Grades (if my profile)
$grades = [];
if ($isMyProfile) {
    $grades = db_all("
        SELECT sub.grade, sub.submitted_at, a.title AS assignment_title, a.max_grade
        FROM assignment_submissions sub
        JOIN assignments a ON a.id = sub.assignment_id
        WHERE sub.student_id = ? AND sub.status = 'graded'
        ORDER BY sub.graded_at DESC
    ", [$userId]);
}

$editMode = $request->query('edit') === '1' && $isMyProfile;

const PAGE_TITLE = 'Личный кабинет';
include 'includes/header.php';
?>

<?php if ($editMode): ?>
    <!-- Edit Form -->
    <div class="section-header">
        <h1 class="section-title">✏️ Редактирование профиля</h1>
        <a href="/profile.php" class="btn btn-sm btn-secondary">Отмена</a>
    </div>

    <div class="card" style="padding: 32px;">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            
            <div class="grid-2">
                <div class="form-group">
                    <label>ФИО *</label>
                    <input type="text" name="full_name" required value="<?= e((string)$user['full_name']) ?>">
                </div>
                <div class="form-group">
                    <?php if ($user['role'] === 'student'): ?>
                        <label>Академическая группа</label>
                        <input type="text" name="group_name" value="<?= e((string)$user['group_name']) ?>" placeholder="Напр: ПМИ-2-24">
                    <?php else: ?>
                        <label>Должность / Кафедра</label>
                        <input type="text" name="skills" value="<?= e((string)$user['skills']) ?>" placeholder="Кафедра ПОКС">
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label>О себе (Биография)</label>
                <textarea name="bio" rows="4" placeholder="Расскажите о своих интересах и целях..."><?= e((string)$user['bio']) ?></textarea>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Аватар</label>
                    <input type="file" name="avatar" accept="image/*" data-avatar-cropper>
                    <small style="font-size:12px;color:var(--text-muted);display:block;margin-top:4px;">
                        После выбора файла откроется окно обрезки.
                    </small>
                </div>
                <div class="form-group">
                    <label>Новый пароль (оставьте пустым, если не хотите менять)</label>
                    <input type="password" name="password" placeholder="••••••••">
                </div>
            </div>

            <?php if ($user['role'] === 'student'): ?>
                <div class="grid-2">
                    <div class="form-group">
                        <label>Навыки (через запятую)</label>
                        <input type="text" name="skills" value="<?= e((string)$user['skills']) ?>" placeholder="PHP, Python, Design...">
                    </div>
                    <div class="form-group">
                        <label>Видео-презентация (URL)</label>
                        <input type="url" name="video_url" value="<?= e((string)$user['video_url']) ?>" placeholder="YouTube или Google Drive">
                    </div>
                </div>

                <div class="form-group">
                    <label class="check">
                        <input type="checkbox" name="is_email_public" <?= ($user['is_email_public'] ?? 0) ? 'checked' : '' ?>>
                        Показывать мой email всем пользователям
                    </label>
                </div>
            <?php endif; ?>

            <div style="margin-top: 24px; text-align: right;">
                <button type="submit" class="btn">💾 Сохранить изменения</button>
            </div>
        </form>
    </div>

<?php else: ?>
    <!-- Portfolio View -->
    <div class="portfolio-container" style="display: grid; grid-template-columns: 320px 1fr; gap: 32px; align-items: start;">
        
        <!-- Sidebar Info -->
        <aside>
            <div class="card" style="padding: 32px; text-align: center; position: sticky; top: 24px;">
                <div style="position: relative; display: inline-block; margin-bottom: 20px;">
                    <img src="<?= $user['avatar_path'] ?: 'https://ui-avatars.com/api/?name='.urlencode((string)$user['full_name']).'&background=random&size=200' ?>" 
                         style="width: 160px; height: 160px; border-radius: 40px; object-fit: cover; box-shadow: var(--shadow-lg); border: 4px solid var(--surface);" alt="">
                    <?php if ($isMyProfile): ?>
                        <a href="?edit=1" style="position: absolute; bottom: 0; right: 0; background: var(--primary); color: white; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; text-decoration: none; border: 3px solid var(--surface); box-shadow: var(--shadow-md);">✏️</a>
                    <?php endif; ?>
                </div>

                <h1 style="font-size: 22px; font-weight: 800; margin-bottom: 4px; color: var(--text);"><?= e((string)$user['full_name']) ?></h1>

                <?php if ($isMyProfile): ?>
                    <button type="button" onclick="window.print()" class="btn btn-sm btn-ghost" data-no-print
                            style="position:absolute;top:16px;right:16px;" title="Скачать портфолио как PDF">
                        <i class="fi fi-rr-print" aria-hidden="true"></i> PDF
                    </button>
                <?php endif; ?>
                <p class="text-muted" style="font-size: 14px; margin-bottom: 16px;">
                    <?php if (isAdmin()): ?>
                        🛡️ Администратор системы
                    <?php elseif ($user['role'] === 'teacher'): ?>
                        👨‍🏫 Преподаватель ОшГУ
                    <?php else: ?>
                        🎓 Студент группы <?= e((string)($user['group_name'] ?: 'Не указана')) ?>
                    <?php endif; ?>
                </p>
                
                <?php if (!isAdmin()): ?>
                <div style="display: flex; justify-content: center; gap: 12px; margin-bottom: 24px;">
                    <div class="badge badge-success" style="padding: 8px 16px; font-weight: 800; font-size: 13px;">
                        🏆 <?= (int)$user['points'] ?> очков
                    </div>
                </div>
                <?php endif; ?>

                <div style="text-align: left; border-top: 1px solid var(--border); padding-top: 20px;">
                    <?php if ($user['is_email_public'] || $isMyProfile || isAdmin()): ?>
                        <div style="margin-bottom: 12px;">
                            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); margin-bottom: 4px;">Email</div>
                            <div style="font-size: 14px; font-weight: 600;"><?= e((string)$user['email']) ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if ($user['skills']): ?>
                        <div>
                            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); margin-bottom: 8px;">Навыки</div>
                            <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                                <?php foreach (explode(',', (string)$user['skills']) as $skill): ?>
                                    <span class="badge" style="font-size: 10px;"><?= e(trim($skill)) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main>
            <?php if ($user['bio']): ?>
                <div class="card card-flat" style="padding: 24px; margin-bottom: 32px;">
                    <h3 style="font-size: 16px; font-weight: 800; margin-bottom: 12px;">📝 О себе</h3>
                    <p style="font-size: 15px; line-height: 1.7; color: var(--text-main);"><?= nl2br(e((string)$user['bio'])) ?></p>
                </div>
            <?php endif; ?>

            <!-- Projects Portfolio -->
            <?php if (!isAdmin()): ?>
            <div class="section-header">
                <h2 class="section-title" style="font-size: 20px;">📁 Портфолио проектов</h2>
                <?php if ($isMyProfile): ?>
                    <a href="/add_project.php" class="btn btn-sm">+ Добавить проект</a>
                <?php endif; ?>
            </div>

            <?php if (empty($projects)): ?>
                <div class="card" style="text-align: center; padding: 40px; margin-bottom: 40px;">
                    <p class="text-muted">Проектов пока не добавлено.</p>
                </div>
            <?php else: ?>
                <div class="grid-2" style="margin-bottom: 40px;">
                    <?php foreach ($projects as $p): ?>
                        <a href="/project_view.php?id=<?= (int)$p['id'] ?>" class="card card-flat" style="text-decoration: none; color: inherit; padding: 20px; transition: transform 0.2s;">
                            <div style="display:flex; justify-content:space-between; margin-bottom:12px;">
                                <div style="font-size: 24px;">🚀</div>
                                <?= project_status_badge((string)$p['status']) ?>
                            </div>
                            <h4 style="font-size: 16px; font-weight: 800; margin-bottom: 6px;"><?= e((string)$p['title']) ?></h4>
                            <p class="text-muted" style="font-size: 13px; line-height: 1.5; margin-bottom: 12px;"><?= e(mb_substr((string)$p['description'], 0, 100)) ?>...</p>
                            <div style="font-size: 11px; font-weight: 700; color: var(--primary);">СМОТРЕТЬ ПРОЕКТ →</div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php endif; /* !isAdmin() */?>

            <?php if (isAdmin()): ?>
            <!-- Admin System Dashboard -->
            <div class="section-header" style="margin-bottom: 20px;">
                <h2 class="section-title" style="font-size: 20px;">📊 Статистика системы</h2>
                <a href="/admin_users.php" class="btn btn-sm">🛡 Панель администратора</a>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 16px; margin-bottom: 32px;">
                <?php
                $adminCards = [
                    ['icon' => '👥', 'label' => 'Всего пользователей', 'value' => $adminStats['users'],    'color' => '#3b82f6'],
                    ['icon' => '🎓', 'label' => 'Студентов',          'value' => $adminStats['students'],  'color' => '#8b5cf6'],
                    ['icon' => '👩‍🏫', 'label' => 'Преподавателей',    'value' => $adminStats['teachers'],  'color' => '#f59e0b'],
                    ['icon' => '🟢', 'label' => 'Сейчас онлайн',      'value' => $adminStats['online'],    'color' => '#10b981'],
                    ['icon' => '📁', 'label' => 'Проектов',           'value' => $adminStats['projects'],  'color' => '#e50914'],
                    ['icon' => '💬', 'label' => 'Сообщений',          'value' => $adminStats['messages'],  'color' => '#06b6d4'],
                    ['icon' => '🖼️', 'label' => 'Фото в галерее',    'value' => $adminStats['gallery'],   'color' => '#ec4899'],
                    ['icon' => '⭐', 'label' => 'Premium',             'value' => $adminStats['premium'],   'color' => '#f59e0b'],
                ];
                foreach ($adminCards as $card): ?>
                <div style="background: var(--surface); border: 1px solid var(--border); border-radius: 18px; padding: 20px 16px; text-align: center; box-shadow: var(--shadow-sm); transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform=''">
                    <div style="font-size: 28px; margin-bottom: 8px;"><?= $card['icon'] ?></div>
                    <div style="font-size: 26px; font-weight: 900; color: <?= $card['color'] ?>; line-height: 1;"><?= $card['value'] ?></div>
                    <div style="font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em; margin-top: 6px;"><?= $card['label'] ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 32px;">
                <a href="/admin_users.php" class="card card-flat" style="padding: 20px; text-decoration: none; color: inherit; display: flex; align-items: center; gap: 16px; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform=''">
                    <div style="width: 48px; height: 48px; background: rgba(59,130,246,0.1); color: #3b82f6; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink:0;">👥</div>
                    <div><div style="font-weight: 800; margin-bottom: 2px;">Управление пользователями</div><div style="font-size: 12px; color: var(--text-muted);">Студенты, учителя, права доступа</div></div>
                </a>
                <a href="/admin_settings.php" class="card card-flat" style="padding: 20px; text-decoration: none; color: inherit; display: flex; align-items: center; gap: 16px; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform=''">
                    <div style="width: 48px; height: 48px; background: rgba(245,158,11,0.1); color: #f59e0b; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink:0;">⚙️</div>
                    <div><div style="font-weight: 800; margin-bottom: 2px;">Настройки системы</div><div style="font-size: 12px; color: var(--text-muted);">Группа, расписание, параметры</div></div>
                </a>
                <a href="/gallery.php" class="card card-flat" style="padding: 20px; text-decoration: none; color: inherit; display: flex; align-items: center; gap: 16px; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform=''">
                    <div style="width: 48px; height: 48px; background: rgba(236,72,153,0.1); color: #ec4899; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink:0;">🖼️</div>
                    <div><div style="font-weight: 800; margin-bottom: 2px;">Галерея</div><div style="font-size: 12px; color: var(--text-muted);">Управление фотографиями</div></div>
                </a>
                <a href="/students.php" class="card card-flat" style="padding: 20px; text-decoration: none; color: inherit; display: flex; align-items: center; gap: 16px; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform=''">
                    <div style="width: 48px; height: 48px; background: rgba(139,92,246,0.1); color: #8b5cf6; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink:0;">📋</div>
                    <div><div style="font-weight: 800; margin-bottom: 2px;">Список студентов</div><div style="font-size: 12px; color: var(--text-muted);">Просмотр профилей студентов</div></div>
                </a>
            </div>
            <?php endif; /* isAdmin() */?>

            <!-- Success / Grades (My Profile only) -->
            <?php if ($isMyProfile && !empty($grades)): ?>
                <div class="section-header">
                    <h2 class="section-title" style="font-size: 20px;">📊 Успеваемость</h2>
                </div>
                <div class="card card-flat" style="padding: 0; overflow: hidden;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: var(--surface-2); font-size: 12px; font-weight: 700; text-transform: uppercase;">
                                <th style="padding: 12px 20px; text-align: left;">Задание</th>
                                <th style="padding: 12px 20px; text-align: center;">Оценка</th>
                                <th style="padding: 12px 20px; text-align: right;">Дата</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($grades as $g): ?>
                                <tr style="border-top: 1px solid var(--border);">
                                    <td style="padding: 12px 20px; font-size: 14px; font-weight: 600;"><?= e((string)$g['assignment_title']) ?></td>
                                    <td style="padding: 12px 20px; text-align: center;">
                                        <span class="badge badge-success" style="font-weight: 800; font-size: 14px;">
                                            <?= e((string)$g['grade']) ?> / <?= (int)$g['max_grade'] ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px 20px; text-align: right; font-size: 12px; color: var(--text-muted);">
                                        <?= date('d.m.Y', strtotime((string)$g['submitted_at'])) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        </main>
    </div>
<?php endif; ?>

<script src="/assets/js/avatar-cropper.js?v=<?= e(asset_v('assets/js/avatar-cropper.js')) ?>" defer></script>

<?php include 'includes/footer.php'; ?>
