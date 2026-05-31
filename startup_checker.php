<?php
require_once 'bootstrap.php';
include 'includes/header.php';

$url     = get_setting('startup_checker_url', '');
$enabled = get_setting('startup_checker_enabled', '1') === '1';
?>

<style>
.sc-hero {
    background: linear-gradient(135deg, #0a1628 0%, #0f2444 50%, #071524 100%);
    border-radius: 24px;
    padding: 60px 40px;
    margin-bottom: 32px;
    position: relative;
    overflow: hidden;
    text-align: center;
    color: white;
}
.sc-hero::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at 30% 50%, rgba(16,185,129,0.2), transparent 50%),
                radial-gradient(circle at 75% 30%, rgba(59,130,246,0.15), transparent 40%);
    pointer-events: none;
}
.sc-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(16,185,129,0.15);
    border: 1px solid rgba(16,185,129,0.3);
    color: #34d399;
    padding: 6px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 20px;
}
.sc-hero h2 {
    font-size: 52px;
    font-weight: 900;
    background: linear-gradient(135deg, #34d399, #60a5fa, #a78bfa);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 16px;
    line-height: 1.1;
}
.sc-hero p {
    font-size: 18px;
    color: rgba(255,255,255,0.7);
    max-width: 620px;
    margin: 0 auto 32px;
}
.sc-launch-btn {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    background: linear-gradient(135deg, #059669, #0284c7);
    color: white;
    text-decoration: none;
    padding: 16px 40px;
    border-radius: 16px;
    font-size: 18px;
    font-weight: 700;
    transition: all 0.3s ease;
    box-shadow: 0 8px 30px rgba(5,150,105,0.4);
    border: none;
    cursor: pointer;
}
.sc-launch-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 40px rgba(5,150,105,0.5);
    color: white;
}
.sc-features {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 20px;
    margin-bottom: 40px;
}
.sc-feature {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 18px;
    padding: 28px 22px;
    transition: all 0.3s;
}
.sc-feature:hover {
    transform: translateY(-4px);
    border-color: rgba(16,185,129,0.4);
    box-shadow: 0 12px 40px rgba(16,185,129,0.12);
}
.sc-feature .fi { font-size: 30px; margin-bottom: 12px; }
.sc-feature h3 { font-size: 16px; font-weight: 700; margin-bottom: 8px; color: var(--text); }
.sc-feature p  { font-size: 14px; color: var(--text-muted); }
.sc-steps {
    counter-reset: step;
    display: flex;
    flex-direction: column;
    gap: 16px;
    margin-bottom: 40px;
}
.sc-step {
    display: flex;
    align-items: flex-start;
    gap: 16px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 20px 24px;
}
.sc-step-num {
    counter-increment: step;
    width: 36px;
    height: 36px;
    background: linear-gradient(135deg, #059669, #0284c7);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 16px;
    flex-shrink: 0;
}
.sc-step-num::before { content: counter(step); }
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
.iframe-dots { display: flex; gap: 6px; }
.iframe-dots span { width: 12px; height: 12px; border-radius: 50%; }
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

<div class="sc-hero">
    <div class="sc-badge">🔍 AI-анализ стартапов • Кыргызстан</div>
    <h2>STARTUP CHECKER</h2>
    <p>Загрузи свой стартап-проект и получи автоматический AI-анализ: качество, плагиат, рекомендации — всё в одном месте.</p>
    <?php if ($enabled && $url): ?>
        <a href="<?= e($url) ?>" target="_blank" class="sc-launch-btn">
            🔍 Открыть Startup Checker
        </a>
    <?php else: ?>
        <div style="background:rgba(255,255,255,0.1);border-radius:14px;padding:16px 24px;display:inline-block;color:rgba(255,255,255,0.6);">
            ⚙️ Сервис временно недоступен. Администратор настроит ссылку.
        </div>
    <?php endif; ?>
</div>

<div class="section-header">
    <h2 class="section-title">Возможности платформы</h2>
</div>
<div class="sc-features">
    <div class="sc-feature">
        <div class="fi">🤖</div>
        <h3>AI-анализ текста</h3>
        <p>Искусственный интеллект оценивает качество написания, структуру и содержание проекта.</p>
    </div>
    <div class="sc-feature">
        <div class="fi">🔎</div>
        <h3>Проверка плагиата</h3>
        <p>Автоматическое сравнение с базой данных для выявления заимствованного контента.</p>
    </div>
    <div class="sc-feature">
        <div class="fi">📊</div>
        <h3>Детальный отчёт</h3>
        <p>Подробный отчёт с баллами, замечаниями и рекомендациями по улучшению.</p>
    </div>
    <div class="sc-feature">
        <div class="fi">📄</div>
        <h3>RTF, DOCX, PDF</h3>
        <p>Поддержка всех популярных форматов документов для удобной загрузки материалов.</p>
    </div>
</div>

<div class="section-header">
    <h2 class="section-title">Как это работает?</h2>
</div>
<div class="sc-steps">
    <div class="sc-step">
        <div class="sc-step-num"></div>
        <div>
            <strong>Загрузи документ</strong>
            <p style="color:var(--text-muted);font-size:14px;margin-top:4px;">Загрузи свой проект в формате RTF, DOCX или PDF (до 15 МБ)</p>
        </div>
    </div>
    <div class="sc-step">
        <div class="sc-step-num"></div>
        <div>
            <strong>AI анализирует</strong>
            <p style="color:var(--text-muted);font-size:14px;margin-top:4px;">Система автоматически проверяет качество, структуру и оригинальность текста</p>
        </div>
    </div>
    <div class="sc-step">
        <div class="sc-step-num"></div>
        <div>
            <strong>Получи отчёт</strong>
            <p style="color:var(--text-muted);font-size:14px;margin-top:4px;">Просматривай детальный отчёт с оценками и рекомендациями по улучшению</p>
        </div>
    </div>
    <div class="sc-step">
        <div class="sc-step-num"></div>
        <div>
            <strong>Улучши проект</strong>
            <p style="color:var(--text-muted);font-size:14px;margin-top:4px;">Доработай проект с учётом рекомендаций и загрузи снова для повторной проверки</p>
        </div>
    </div>
</div>

<?php if ($enabled && $url): ?>
<div class="section-header">
    <h2 class="section-title">Предварительный просмотр</h2>
    <a href="<?= e($url) ?>" target="_blank" class="btn btn-small btn-outline">↗ Открыть в новой вкладке</a>
</div>
<div class="iframe-container">
    <div class="iframe-toolbar">
        <div class="iframe-dots"><span></span><span></span><span></span></div>
        <div class="iframe-url"><?= e($url) ?></div>
        <a href="<?= e($url) ?>" target="_blank" class="btn btn-small" style="padding:5px 14px;font-size:13px;">↗</a>
    </div>
    <iframe src="<?= e($url) ?>"
            style="width:100%;height:700px;border:none;display:block;"
            title="Startup Checker">
    </iframe>
</div>
<?php endif; ?>

<?php if (isAdmin()): ?>
<div class="glass-panel" style="padding:20px;border-radius:16px;background:rgba(5,150,105,0.06);border:1px solid rgba(5,150,105,0.2);margin-bottom:40px;">
    <strong>⚙️ Настройки (только для администратора):</strong>
    <p style="color:var(--text-muted);font-size:14px;margin:8px 0;">Текущая ссылка: <code><?= e($url ?: 'Не установлена') ?></code></p>
    <a href="admin_settings.php" class="btn btn-small" style="background:linear-gradient(135deg,#059669,#0284c7);margin-top:8px;">Изменить ссылку</a>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
