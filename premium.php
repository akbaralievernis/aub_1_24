<?php
require_once 'bootstrap.php';
requireAuth();

$pdo = db();
$currentUserId = currentUserId();

// Check if user is already premium
$stmt = $pdo->prepare("SELECT is_premium FROM users WHERE id = ?");
$stmt->execute([$currentUserId]);
$isPremium = (bool)$stmt->fetchColumn();

// Premium is now assigned by admin only

include 'includes/header.php';
$ok = flash_get('success');
?>

<style>
.premium-hero {
    background: linear-gradient(135deg, #111827, #374151);
    color: white;
    border-radius: 24px;
    padding: 60px 40px;
    text-align: center;
    position: relative;
    overflow: hidden;
    margin-bottom: 40px;
}
.premium-hero::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 600px;
    height: 600px;
    background: radial-gradient(circle, rgba(229,9,20,0.2), transparent 70%);
    pointer-events: none;
}
.premium-title {
    font-size: 48px;
    font-weight: 900;
    margin-bottom: 16px;
    background: linear-gradient(135deg, #fcd34d, #fbbf24);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 24px;
    margin-bottom: 40px;
}
.feature-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 32px;
    text-align: center;
    transition: transform 0.3s;
}
.feature-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.05);
}
.feature-icon {
    font-size: 48px;
    margin-bottom: 20px;
}
.premium-btn {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: white;
    border: none;
    padding: 16px 40px;
    font-size: 20px;
    font-weight: 700;
    border-radius: 30px;
    cursor: pointer;
    transition: all 0.3s;
    box-shadow: 0 10px 20px rgba(245,158,11,0.3);
}
.premium-btn:hover {
    transform: scale(1.05);
    box-shadow: 0 15px 30px rgba(245,158,11,0.4);
}
</style>

<div class="container" style="max-width: 1000px;">
    <?php if ($ok): ?><div class="msg ok" style="margin-bottom:20px;"><?= e($ok) ?></div><?php endif; ?>

    <div class="premium-hero">
        <h1 class="premium-title">Student Portal Premium</h1>
        <p style="font-size:20px; opacity:0.9; max-width:600px; margin:0 auto 32px;">
            Ускорьте свое обучение с помощью встроенного искусственного интеллекта и эксклюзивных инструментов!
        </p>
        
        <?php if ($isPremium): ?>
            <div style="background:rgba(16,185,129,0.2); border:2px solid #10b981; color:#10b981; padding:16px 32px; border-radius:16px; display:inline-block; font-size:20px; font-weight:700;">
                ✅ Вы уже являетесь Premium пользователем!
            </div>
            <div style="margin-top: 24px;">
                <a href="ai_tutor.php" class="btn">Перейти к ИИ-Ассистенту →</a>
            </div>
        <?php else: ?>
            <div style="background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.2); padding:24px; border-radius:16px; display:inline-block;">
                <p style="font-size:18px; margin-bottom:0;">Для получения Premium доступа, пожалуйста, обратитесь к администратору или куратору.</p>
            </div>
        <?php endif; ?>
    </div>

    <h2 style="text-align:center; font-size:32px; margin-bottom:32px;">Что входит в Premium?</h2>
    
    <div class="features-grid">
        <div class="feature-card">
            <div class="feature-icon">🤖</div>
            <h3 style="font-size:20px; margin-bottom:12px;">Личный ИИ-Ассистент</h3>
            <p style="color:var(--text-muted); line-height:1.6;">Анализ ваших задач, пошаговое руководство к решению без предоставления готовых ответов, подсказки по коду.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">📊</div>
            <h3 style="font-size:20px; margin-bottom:12px;">Умный Анализ</h3>
            <p style="color:var(--text-muted); line-height:1.6;">ИИ проанализирует ваши ошибки в проектах и даст персонализированные рекомендации по улучшению.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">🚀</div>
            <h3 style="font-size:20px; margin-bottom:12px;">Генерация Презентаций</h3>
            <p style="color:var(--text-muted); line-height:1.6;">Автоматическое составление структуры презентаций и программ для ваших заданий.</p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
