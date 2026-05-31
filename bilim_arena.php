<?php
require_once 'bootstrap.php';
include 'includes/header.php';

$url     = get_setting('bilim_arena_url', '');
$enabled = get_setting('bilim_arena_enabled', '1') === '1';
?>

<style>
.service-hero {
    background: linear-gradient(135deg, #0b1020 0%, #1a1040 50%, #0b1020 100%);
    border-radius: 24px;
    padding: 60px 40px;
    margin-bottom: 32px;
    position: relative;
    overflow: hidden;
    text-align: center;
    color: white;
}
.service-hero::before {
    content: '';
    position: absolute;
    top: -60%;
    left: -20%;
    width: 140%;
    height: 250%;
    background: radial-gradient(circle at 40% 40%, rgba(139,92,246,0.25), transparent 50%),
                radial-gradient(circle at 80% 70%, rgba(59,130,246,0.2), transparent 40%);
    pointer-events: none;
}
.service-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(139,92,246,0.2);
    border: 1px solid rgba(139,92,246,0.4);
    color: #a78bfa;
    padding: 6px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 20px;
}
.service-hero h2 {
    font-size: 52px;
    font-weight: 900;
    background: linear-gradient(135deg, #a78bfa, #60a5fa, #34d399);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 16px;
    line-height: 1.1;
}
.service-hero p {
    font-size: 18px;
    color: rgba(255,255,255,0.7);
    max-width: 600px;
    margin: 0 auto 32px;
}
.launch-btn {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    background: linear-gradient(135deg, #7c3aed, #2563eb);
    color: white;
    text-decoration: none;
    padding: 16px 40px;
    border-radius: 16px;
    font-size: 18px;
    font-weight: 700;
    transition: all 0.3s ease;
    box-shadow: 0 8px 30px rgba(124,58,237,0.4);
    border: none;
    cursor: pointer;
}
.launch-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 40px rgba(124,58,237,0.5);
    color: white;
}
.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 20px;
    margin-bottom: 40px;
}
.feature-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 18px;
    padding: 28px 24px;
    transition: all 0.3s ease;
}
.feature-card:hover {
    transform: translateY(-4px);
    border-color: rgba(139,92,246,0.4);
    box-shadow: 0 12px 40px rgba(139,92,246,0.15);
}
.feature-icon {
    font-size: 32px;
    margin-bottom: 14px;
}
.feature-card h3 {
    font-size: 17px;
    font-weight: 700;
    margin-bottom: 8px;
    color: var(--text);
}
.feature-card p {
    font-size: 14px;
    color: var(--text-muted);
}
.iframe-container {
    background: var(--surface);
    border-radius: 20px;
    overflow: hidden;
    border: 1px solid var(--border);
    box-shadow: var(--shadow-md);
    margin-bottom: 40px;
}
.iframe-toolbar {
    background: var(--surface-2);
    padding: 10px 16px;
    display: flex;
    align-items: center;
    gap: 10px;
    border-bottom: 1px solid var(--border);
}
.iframe-dots {
    display: flex; gap: 6px;
}
.iframe-dots span {
    width: 12px; height: 12px;
    border-radius: 50%;
}
.iframe-dots span:nth-child(1) { background: #ef4444; }
.iframe-dots span:nth-child(2) { background: #f59e0b; }
.iframe-dots span:nth-child(3) { background: #10b981; }
.iframe-url {
    flex: 1;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 5px 12px;
    font-size: 13px;
    color: var(--text-muted);
    font-family: monospace;
}
</style>

<div class="service-hero">
    <div class="service-badge">🚀 Мектеп e-sport • 100% Кыргызча</div>
    <h2>БИЛИМ АРЕНА</h2>
    <p>Билим менен бийиктикке! Логикаңды сынап, реакцияңды өстүр. Оюн аркылуу билим ал!</p>
    <?php if ($enabled && $url): ?>
        <a href="<?= e($url) ?>" target="_blank" class="launch-btn">
            🚀 Билим Арена'ны ачуу
        </a>
    <?php else: ?>
        <div style="background:rgba(255,255,255,0.1);border-radius:14px;padding:16px 24px;display:inline-block;color:rgba(255,255,255,0.6);">
            ⚙️ Сервис временно недоступен. Администратор настроит ссылку.
        </div>
    <?php endif; ?>
</div>

<div class="section-header">
    <h2 class="section-title">Что такое Билим Арена?</h2>
</div>
<div class="features-grid">
    <div class="feature-card">
        <div class="feature-icon">🎮</div>
        <h3>Образовательные игры</h3>
        <p>Интерактивные игры, которые развивают логику, память и скорость реакции.</p>
    </div>
    <div class="feature-card">
        <div class="feature-icon">🏆</div>
        <h3>Соревнования</h3>
        <p>Соревнуйся с одногруппниками и занимай места в рейтинге лучших игроков.</p>
    </div>
    <div class="feature-card">
        <div class="feature-icon">📷</div>
        <h3>AI и нейросети</h3>
        <p>Интерактивные игры с веб-камерой и нейронными сетями для полного погружения.</p>
    </div>
    <div class="feature-card">
        <div class="feature-icon">🌐</div>
        <h3>100% Кыргызча</h3>
        <p>Платформа полностью на кыргызском языке — для нашей культуры и молодёжи.</p>
    </div>
</div>

<?php if ($enabled && $url): ?>
<div class="section-header">
    <h2 class="section-title">Предварительный просмотр</h2>
    <a href="<?= e($url) ?>" target="_blank" class="btn btn-small btn-outline">↗ Открыть в новой вкладке</a>
</div>
<div class="iframe-container">
    <div class="iframe-toolbar">
        <div class="iframe-dots">
            <span></span><span></span><span></span>
        </div>
        <div class="iframe-url"><?= e($url) ?></div>
        <a href="<?= e($url) ?>" target="_blank" class="btn btn-small" style="padding:5px 14px;font-size:13px;">↗</a>
    </div>
    <iframe src="<?= e($url) ?>" 
            style="width:100%;height:700px;border:none;display:block;"
            title="Билим Арена"
            sandbox="allow-scripts allow-same-origin allow-forms allow-popups">
    </iframe>
</div>
<?php endif; ?>

<?php if (isAdmin()): ?>
<div class="glass-panel" style="padding:20px;border-radius:16px;background:rgba(124,58,237,0.06);border:1px solid rgba(124,58,237,0.15);margin-bottom:40px;">
    <strong>⚙️ Настройки (только для администратора):</strong>
    <p style="color:var(--text-muted);font-size:14px;margin:8px 0;">Текущая ссылка: <code><?= e($url ?: 'Не установлена') ?></code></p>
    <a href="admin_settings.php" class="btn btn-small" style="background:linear-gradient(135deg,#7c3aed,#2563eb);margin-top:8px;">Изменить ссылку</a>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
