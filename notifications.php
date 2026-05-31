<?php
require_once 'bootstrap.php';
requireAuth();

$pdo    = db();
$userId = currentUserId();

// Mark all as read if requested
if (isset($_GET['mark_read'])) {
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$userId]);
    redirect('notifications.php');
}

// Load notifications
$notifs = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
$notifs->execute([$userId]);
$notifications = $notifs->fetchAll();

// Mark displayed as read
$pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND is_read=0")->execute([$userId]);

include 'includes/header.php';
?>

<div class="section-header">
    <div>
        <h2 class="section-title">🔔 Уведомления</h2>
    </div>
    <a href="notifications.php?mark_read=1" class="btn btn-small btn-outline">✓ Отметить все прочитанными</a>
</div>

<?php if (empty($notifications)): ?>
    <div class="glass-panel" style="text-align:center;padding:80px 40px;margin-bottom:40px;">
        <div style="font-size:72px;margin-bottom:20px;">🔔</div>
        <h3 style="font-size:22px;font-weight:700;margin-bottom:8px;">Уведомлений нет</h3>
        <p style="color:var(--text-muted);">Здесь будут появляться уведомления о новых заданиях, оценках и комментариях.</p>
    </div>
<?php else: ?>
    <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:40px;">
    <?php 
    $icons = [
        'new_assignment' => '📋',
        'grade_received' => '⭐',
        'comment'        => '💬',
        'announcement'   => '📢',
        'submission'     => '📤',
    ];
    $colors = [
        'new_assignment' => '#3b82f6',
        'grade_received' => '#f59e0b',
        'comment'        => '#8b5cf6',
        'announcement'   => '#e50914',
        'submission'     => '#10b981',
    ];
    foreach ($notifications as $n): 
        $icon  = $icons[$n['type']] ?? '🔔';
        $color = $colors[$n['type']] ?? '#6b7280';
    ?>
    <div class="glass-panel" style="padding:18px 22px;border-radius:16px;display:flex;align-items:center;gap:16px;
         border-left:4px solid <?= $color ?>;">
        <div style="font-size:28px;flex-shrink:0;"><?= $icon ?></div>
        <div style="flex:1;min-width:0;">
            <div style="font-weight:700;margin-bottom:3px;"><?= e($n['title']) ?></div>
            <div style="font-size:14px;color:var(--text-muted);"><?= e($n['message']) ?></div>
            <div style="font-size:12px;color:var(--text-muted);margin-top:4px;">🕐 <?= time_ago($n['created_at']) ?></div>
        </div>
        <?php if ($n['link']): ?>
            <a href="<?= e($n['link']) ?>" class="btn btn-small btn-outline" style="flex-shrink:0;">Перейти →</a>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
