<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

$notifCount  = isLoggedIn() ? unread_notifications() : 0;
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');

$pageTitle = defined('PAGE_TITLE') ? PAGE_TITLE . ' — ' . APP_NAME : APP_NAME . ' · Студенческий портал';
$pageDesc  = defined('PAGE_DESC')  ? PAGE_DESC  : 'OkuSpace — современный студенческий портал МФТИТ ОшГУ. Задания, проекты, ИИ-тьютор, мессенджер и рейтинг в одном месте.';
?>
<!DOCTYPE html>
<html lang="<?= isset($currentLang) && $currentLang === 'kg' ? 'ky' : 'ru' ?>" data-page="<?= e($currentPage) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#090c14" media="(prefers-color-scheme: dark)">
    <meta name="color-scheme" content="light dark">
    <meta name="description" content="<?= e($pageDesc) ?>">
    <meta name="format-detection" content="telephone=no">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDesc) ?>">
    <meta property="og:locale" content="<?= isset($currentLang) && $currentLang === 'kg' ? 'ky_KG' : 'ru_RU' ?>">
    <title><?= e($pageTitle) ?></title>

    <!-- Favicon (inline SVG, мгновенный) -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='20' fill='%23e50914'/><path d='M50 25L20 45L50 65L80 45L50 25Z' fill='white'/><path d='M50 10L53 18L62 21L53 24L50 32L47 24L38 21L47 18L50 10Z' fill='white'/></svg>">
    <link rel="manifest" href="/manifest.webmanifest">

    <!-- Preconnect / preload -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn-uicons.flaticon.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/style.css?v=<?= e(asset_v('style.css')) ?>">
    <link rel="stylesheet" href="/assets/css/components.css?v=<?= e(asset_v('assets/css/components.css')) ?>">
    <?php if (in_array($currentPage, ['deutsch.php', 'videos.php'], true)): ?>
        <link rel="stylesheet" href="/assets/css/modern_theme.css?v=<?= e(asset_v('assets/css/modern_theme.css')) ?>">
    <?php endif; ?>

    <!-- Flaticon UIcons -->
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css">

    <!-- Тема: ставим до отрисовки, чтобы избежать «вспышки» -->
    <script>
        (function () {
            try {
                var t = localStorage.getItem('theme');
                if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            } catch (_) {}
        })();
    </script>
</head>
<body>

<a href="#main-content" class="skip-link">Перейти к содержимому</a>

<header class="navbar" role="banner">
    <div class="container nav-container">

        <a href="/index.php" class="logo" aria-label="OkuSpace — на главную">
            <span class="logo-svg-container" aria-hidden="true">
                <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="50" cy="50" r="22" fill="url(#grad_logo)"/>
                    <ellipse cx="50" cy="50" rx="42" ry="14" transform="rotate(-25 50 50)" stroke="var(--primary)" stroke-width="4" stroke-linecap="round" fill="none"/>
                    <ellipse cx="50" cy="50" rx="42" ry="14" transform="rotate(35 50 50)" stroke="var(--primary)" stroke-width="2" stroke-linecap="round" fill="none" opacity="0.6"/>
                    <path d="M78 20 L80 26 L86 28 L80 30 L78 36 L76 30 L70 28 L76 26 Z" fill="var(--primary)"/>
                    <defs>
                        <linearGradient id="grad_logo" x1="28" y1="28" x2="72" y2="72" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="var(--primary)"/>
                            <stop offset="100%" stop-color="#ff4d4d"/>
                        </linearGradient>
                    </defs>
                </svg>
            </span>
            <span class="logo-text">
                <span class="logo-text-main"><span class="logo-accent">Oku</span><span class="logo-text-space">Space</span></span>
                <span class="logo-text-sub">Elevating Learning</span>
            </span>
        </a>

        <nav class="nav-links" aria-label="Главное меню">
            <?php
            $mainLinks = [
                'index.php'    => __('home'),
                'students.php' => __('students'),
                'projects.php' => __('projects'),
                'deutsch.php'  => '<i class="fi fi-rr-language" aria-hidden="true"></i> Немецкий',
                'premium.php'  => '<i class="fi fi-rr-star" aria-hidden="true" style="color:var(--primary);"></i> Premium',
            ];
            foreach ($mainLinks as $href => $label):
                $isActive = $currentPage === $href;
            ?>
                <a href="/<?= $href ?>" class="nav-link<?= $isActive ? ' active' : '' ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                    <?= $label ?>
                </a>
            <?php endforeach; ?>

            <div class="nav-dropdown">
                <button type="button" class="nav-link nav-dropdown-trigger" aria-haspopup="true" aria-expanded="false">
                    <?= __('services') ?>
                </button>
                <div class="nav-dropdown-content" role="menu">
                    <a href="/activity.php"    role="menuitem"><i class="fi fi-rr-rss" aria-hidden="true"></i> Лента событий</a>
                    <a href="/group.php"        role="menuitem"><i class="fi fi-rr-users" aria-hidden="true"></i> <?= __('group') ?></a>
                    <a href="/leaderboard.php"  role="menuitem"><i class="fi fi-rr-trophy" aria-hidden="true"></i> <?= __('leaderboard') ?></a>
                    <a href="/gallery.php"     role="menuitem"><i class="fi fi-rr-picture" aria-hidden="true"></i> <?= __('gallery') ?></a>
                    <a href="/help_board.php"  role="menuitem"><i class="fi fi-rr-hands-helping" aria-hidden="true"></i> <?= __('help_board') ?></a>
                </div>
            </div>
        </nav>

        <div class="nav-actions">
            <a href="?lang=<?= (isset($currentLang) && $currentLang === 'ru') ? 'kg' : 'ru' ?>"
               class="notif-btn lang-btn"
               title="Сменить язык"
               aria-label="Сменить язык">
                <?= (isset($currentLang) && $currentLang === 'ru') ? 'KG' : 'RU' ?>
            </a>

            <button id="themeToggle" type="button" class="notif-btn" title="Переключить тему" aria-label="Переключить тему">
                <i class="fi fi-rr-moon-stars" id="themeIcon" aria-hidden="true"></i>
            </button>

            <?php if (isLoggedIn()): ?>
                <button type="button" class="notif-btn" data-search-trigger title="Поиск (Ctrl+K)" aria-label="Глобальный поиск">
                    <i class="fi fi-rr-search" aria-hidden="true"></i>
                </button>

                <a href="/notifications.php" class="notif-btn" title="<?= __('notifications') ?>" aria-label="<?= __('notifications') ?>">
                    <i class="fi fi-rr-bell" aria-hidden="true"></i>
                    <?php if ($notifCount > 0): ?>
                        <span class="notif-badge" aria-label="<?= $notifCount ?> непрочитанных"><?= $notifCount > 9 ? '9+' : $notifCount ?></span>
                    <?php endif; ?>
                </a>

                <a href="/messenger.php" class="notif-btn" title="Сообщения" aria-label="Сообщения">
                    <i class="fi fi-rr-envelope" aria-hidden="true"></i>
                </a>

                <?php if (isAdmin()): ?>
                    <a href="/admin/" class="btn btn-ghost btn-sm" title="<?= __('admin_panel') ?>" aria-label="<?= __('admin_panel') ?>"><i class="fi fi-rr-settings" aria-hidden="true"></i></a>
                <?php elseif (isTeacher()): ?>
                    <a href="/teacher_dashboard.php" class="btn btn-ghost btn-sm" title="<?= __('teacher_panel') ?>" aria-label="<?= __('teacher_panel') ?>"><i class="fi fi-rr-chalkboard-user" aria-hidden="true"></i></a>
                <?php endif; ?>

                <a href="/dashboard.php" class="btn btn-sm btn-secondary user-chip">
                    <i class="fi fi-rr-user" aria-hidden="true"></i>
                    <span class="user-chip-name"><?= e(currentUserName()) ?></span>
                </a>
                <a href="/logout.php" class="btn btn-sm btn-ghost" title="<?= __('logout') ?>" aria-label="<?= __('logout') ?>"><i class="fi fi-rr-sign-out-alt" aria-hidden="true"></i></a>
            <?php else: ?>
                <a href="/login.php"    class="btn btn-sm btn-ghost"><?= __('login') ?></a>
                <a href="/register.php" class="btn btn-sm"><?= __('register') ?></a>
            <?php endif; ?>
        </div>

        <button class="hamburger" id="hamBtn" type="button" aria-label="Открыть меню" aria-expanded="false" aria-controls="mobileDrawer">
            <span></span><span></span><span></span>
        </button>
    </div>
</header>

<!-- ─── Mobile drawer ───────────────────────────────────────────────────── -->
<div class="mobile-drawer" id="mobileDrawer" aria-hidden="true">
    <div class="mobile-drawer-backdrop" id="drawerBackdrop"></div>
    <aside class="mobile-drawer-panel" role="dialog" aria-modal="true" aria-label="Меню навигации">
        <button class="drawer-close" id="drawerClose" type="button" aria-label="Закрыть меню">✕</button>

        <a href="/index.php"       class="mobile-nav-link"><i class="fi fi-rr-home" aria-hidden="true"></i> <?= __('home') ?></a>
        <a href="/students.php"    class="mobile-nav-link"><i class="fi fi-rr-users-alt" aria-hidden="true"></i> <?= __('students') ?></a>
        <a href="/group.php"       class="mobile-nav-link"><i class="fi fi-rr-users" aria-hidden="true"></i> <?= __('group') ?></a>
        <a href="/projects.php"    class="mobile-nav-link"><i class="fi fi-rr-folder" aria-hidden="true"></i> <?= __('projects') ?></a>
        <a href="/deutsch.php"     class="mobile-nav-link"><i class="fi fi-rr-language" aria-hidden="true"></i> <?= __('german_course') ?></a>
        <a href="/leaderboard.php" class="mobile-nav-link"><i class="fi fi-rr-trophy" aria-hidden="true"></i> <?= __('leaderboard') ?></a>
        <a href="/gallery.php"     class="mobile-nav-link"><i class="fi fi-rr-picture" aria-hidden="true"></i> <?= __('gallery') ?></a>
        <a href="/help_board.php"  class="mobile-nav-link"><i class="fi fi-rr-hands-helping" aria-hidden="true"></i> <?= __('help_board') ?></a>
        <a href="/premium.php"     class="mobile-nav-link"><i class="fi fi-rr-star" aria-hidden="true"></i> Premium</a>

        <div class="mobile-nav-divider"></div>

        <?php if (isLoggedIn()): ?>
            <a href="/dashboard.php"     class="mobile-nav-link"><i class="fi fi-rr-user" aria-hidden="true"></i> <?= e(currentUserName()) ?></a>
            <a href="/notifications.php" class="mobile-nav-link">
                <i class="fi fi-rr-bell" aria-hidden="true"></i> <?= __('notifications') ?>
                <?php if ($notifCount > 0): ?>
                    <span class="badge badge-error" style="margin-left:auto;"><?= $notifCount ?></span>
                <?php endif; ?>
            </a>
            <a href="/messenger.php"     class="mobile-nav-link"><i class="fi fi-rr-envelope" aria-hidden="true"></i> Сообщения</a>

            <?php if (isTeacher()): ?>
                <a href="/teacher_dashboard.php" class="mobile-nav-link"><i class="fi fi-rr-chalkboard-user" aria-hidden="true"></i> <?= __('teacher_panel') ?></a>
            <?php endif; ?>
            <?php if (isAdmin()): ?>
                <a href="/admin/" class="mobile-nav-link"><i class="fi fi-rr-settings" aria-hidden="true"></i> <?= __('admin_panel') ?></a>
            <?php endif; ?>

            <div class="mobile-nav-divider"></div>
            <a href="/logout.php" class="btn btn-danger w100"><?= __('logout') ?></a>
        <?php else: ?>
            <a href="/login.php"    class="btn btn-ghost w100"><?= __('login') ?></a>
            <a href="/register.php" class="btn w100" style="margin-top:8px;"><?= __('register') ?></a>
        <?php endif; ?>
    </aside>
</div>

<?php
// Баннер «Подтвердите e-mail» для неверифицированных пользователей.
if (isLoggedIn() && empty($_SESSION['_hide_verify_banner'])) {
    try {
        $needVerify = db_value('SELECT 1 FROM users WHERE id = ? AND verified_at IS NULL', [currentUserId()]);
    } catch (\Throwable) { $needVerify = false; }
    if ($needVerify):
?>
<div class="container" style="padding-top:12px;">
    <div class="msg warn" role="status" style="justify-content:space-between;">
        <span>
            <i class="fi fi-rr-envelope" aria-hidden="true"></i>
            Подтвердите ваш e-mail — на него мы отправили письмо со ссылкой.
        </span>
        <a href="?_dismiss_verify=1" class="btn btn-sm btn-ghost">Скрыть</a>
    </div>
</div>
<?php
    endif;
}
if (isset($_GET['_dismiss_verify'])) { $_SESSION['_hide_verify_banner'] = 1; }
?>

<?php // Flash-сообщения, всплывают над main ?>
<?php $flashOk = flash_get('success'); $flashErr = flash_get('error'); $flashInfo = flash_get('info'); ?>
<?php if ($flashOk !== '' || $flashErr !== '' || $flashInfo !== ''): ?>
<div class="container" style="padding-top:16px;">
    <?php if ($flashOk  !== ''): ?><div class="msg ok"><i class="fi fi-rr-check" aria-hidden="true"></i><span><?= e($flashOk) ?></span></div><?php endif; ?>
    <?php if ($flashErr !== ''): ?><div class="msg error"><i class="fi fi-rr-exclamation" aria-hidden="true"></i><span><?= e($flashErr) ?></span></div><?php endif; ?>
    <?php if ($flashInfo!== ''): ?><div class="msg info"><i class="fi fi-rr-info" aria-hidden="true"></i><span><?= e($flashInfo) ?></span></div><?php endif; ?>
</div>
<?php endif; ?>

<main class="container" id="main-content" tabindex="-1" style="padding-top: 32px; padding-bottom: 60px;">

<script src="/assets/js/app.js?v=<?= e(asset_v('assets/js/app.js')) ?>" defer></script>
