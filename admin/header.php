<?php declare(strict_types=1);
// Admin shared header + sidebar
$adminCurrentPage = basename($_SERVER['PHP_SELF'] ?? '');
$adminPageTitle   = defined('ADMIN_PAGE_TITLE') ? ADMIN_PAGE_TITLE : 'Админ-панель';
$stats = [
    'students' => (int) db_value("SELECT COUNT(*) FROM users WHERE role = 'student'"),
    'teachers' => (int) db_value("SELECT COUNT(*) FROM users WHERE role IN ('teacher','admin')"),
    'projects' => (int) db_value("SELECT COUNT(*) FROM projects"),
    'online'   => (int) db_value("SELECT COUNT(*) FROM users WHERE last_seen > DATE_SUB(NOW(), INTERVAL 5 MINUTE)"),
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminPageTitle) ?> — Админ-панель</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/style.css">
    <style>
    /* ─── Admin layout ─────────────────── */
    body { background: #f0f2f5; }

    .admin-wrap {
        display: grid;
        grid-template-columns: 260px 1fr;
        min-height: 100vh;
    }

    /* Sidebar */
    .admin-sidebar {
        background: #0f172a;
        color: white;
        display: flex;
        flex-direction: column;
        position: sticky;
        top: 0;
        height: 100vh;
        overflow-y: auto;
    }

    .admin-logo {
        padding: 24px 20px;
        border-bottom: 1px solid rgba(255,255,255,0.06);
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .admin-logo-icon {
        width: 38px; height: 38px;
        background: var(--primary);
        border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: 18px; flex-shrink: 0;
    }

    .admin-logo-text { font-size: 16px; font-weight: 800; letter-spacing: -0.03em; }
    .admin-logo-sub  { font-size: 11px; color: rgba(255,255,255,0.4); margin-top: 2px; }

    .admin-nav { padding: 16px 12px; flex: 1; }
    .admin-nav-group { margin-bottom: 24px; }
    .admin-nav-label {
        font-size: 10px; font-weight: 700; text-transform: uppercase;
        letter-spacing: 0.1em; color: rgba(255,255,255,0.3);
        padding: 0 8px; margin-bottom: 6px;
    }

    .admin-nav-link {
        display: flex; align-items: center; gap: 10px;
        padding: 10px 12px; border-radius: 10px;
        font-size: 14px; font-weight: 600; color: rgba(255,255,255,0.65);
        transition: all 0.2s; margin-bottom: 2px;
        text-decoration: none;
    }

    .admin-nav-link:hover { background: rgba(255,255,255,0.06); color: white; }
    .admin-nav-link.active { background: var(--primary); color: white; }
    .admin-nav-link .icon { font-size: 16px; width: 20px; text-align: center; }

    .admin-sidebar-footer {
        padding: 16px 12px;
        border-top: 1px solid rgba(255,255,255,0.06);
    }

    /* Main area */
    .admin-main { padding: 32px; overflow-x: hidden; }

    .admin-topbar {
        display: flex; align-items: center; justify-content: space-between;
        margin-bottom: 32px; gap: 16px; flex-wrap: wrap;
    }

    .admin-topbar h1 { font-size: 26px; font-weight: 800; margin: 0; }

    /* Stats strip */
    .admin-stats {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 32px;
    }

    .admin-stat {
        background: var(--surface); border-radius: 16px;
        padding: 20px; border: 1px solid var(--border);
        display: flex; align-items: center; gap: 14px;
    }

    .admin-stat-icon {
        width: 48px; height: 48px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 22px; flex-shrink: 0;
    }

    .admin-stat-val { font-size: 28px; font-weight: 800; line-height: 1; }
    .admin-stat-lbl { font-size: 12px; color: var(--text-muted); font-weight: 600; margin-top: 3px; }

    @media (max-width: 900px) {
        .admin-wrap { grid-template-columns: 1fr; }
        .admin-sidebar { display: none; }
        .admin-stats { grid-template-columns: repeat(2, 1fr); }
    }
    </style>
</head>
<body>
<div class="admin-wrap">

<!-- ─── Sidebar ──────────────────────────────────────────────────────────── -->
<aside class="admin-sidebar">
    <div class="admin-logo">
        <div class="admin-logo-icon">⚙️</div>
        <div>
            <div class="admin-logo-text">Админ-панель</div>
            <div class="admin-logo-sub">АУБ-1-24 · МФТИТ ОшГУ</div>
        </div>
    </div>

    <nav class="admin-nav">
        <div class="admin-nav-group">
            <div class="admin-nav-label">Главное</div>
            <a href="/admin/" class="admin-nav-link <?= $adminCurrentPage === 'index.php' ? 'active' : '' ?>">
                <span class="icon">📊</span> Обзор
            </a>
        </div>

        <div class="admin-nav-group">
            <div class="admin-nav-label">Пользователи</div>
            <a href="/admin/users.php" class="admin-nav-link <?= $adminCurrentPage === 'users.php' ? 'active' : '' ?>">
                <span class="icon">👥</span> Все пользователи
            </a>
            <a href="/admin/users.php?role=student" class="admin-nav-link">
                <span class="icon">🎓</span> Студенты
            </a>
            <a href="/admin/users.php?role=teacher" class="admin-nav-link">
                <span class="icon">👩‍🏫</span> Преподаватели
            </a>
        </div>

        <div class="admin-nav-group">
            <div class="admin-nav-label">Группа</div>
            <a href="/admin/group.php" class="admin-nav-link <?= $adminCurrentPage === 'group.php' ? 'active' : '' ?>">
                <span class="icon">🏫</span> Инфо о группе
            </a>
            <a href="/admin/schedule.php" class="admin-nav-link <?= $adminCurrentPage === 'schedule.php' ? 'active' : '' ?>">
                <span class="icon">📅</span> Расписание
            </a>
            <a href="/admin/subjects.php" class="admin-nav-link <?= $adminCurrentPage === 'subjects.php' ? 'active' : '' ?>">
                <span class="icon">📚</span> Предметы
            </a>
        </div>

        <div class="admin-nav-group">
            <div class="admin-nav-label">Система</div>
            <a href="/admin/settings.php" class="admin-nav-link <?= $adminCurrentPage === 'settings.php' ? 'active' : '' ?>">
                <span class="icon">⚙️</span> Настройки
            </a>
            <a href="/admin/2fa.php" class="admin-nav-link <?= $adminCurrentPage === '2fa.php' ? 'active' : '' ?>">
                <span class="icon">🔐</span> Двухфакторка
            </a>
        </div>
    </nav>

    <div class="admin-sidebar-footer">
        <a href="/dashboard.php" class="admin-nav-link" style="color:rgba(255,255,255,0.5);">
            <span class="icon">🏠</span> На сайт
        </a>
        <a href="/logout.php" class="admin-nav-link" style="color:rgba(239,68,68,0.8);">
            <span class="icon">🚪</span> Выйти
        </a>
    </div>
</aside>

<!-- ─── Main content area ─────────────────────────────────────────────────── -->
<main class="admin-main">

    <!-- Topbar -->
    <div class="admin-topbar">
        <h1><?= e($adminPageTitle) ?></h1>
        <div style="display:flex;align-items:center;gap:10px;">
            <span style="font-size:13px;color:var(--text-muted);">
                👤 <?= e(currentUserName()) ?>
            </span>
            <span style="font-size:11px;background:var(--primary);color:white;padding:4px 10px;border-radius:20px;font-weight:700;">
                ADMIN
            </span>
        </div>
    </div>

    <!-- Stats strip (always visible) -->
    <div class="admin-stats">
        <div class="admin-stat">
            <div class="admin-stat-icon" style="background:rgba(59,130,246,0.1);">🎓</div>
            <div>
                <div class="admin-stat-val" style="color:#3b82f6;"><?= $stats['students'] ?></div>
                <div class="admin-stat-lbl">Студентов</div>
            </div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon" style="background:rgba(139,92,246,0.1);">👩‍🏫</div>
            <div>
                <div class="admin-stat-val" style="color:#8b5cf6;"><?= $stats['teachers'] ?></div>
                <div class="admin-stat-lbl">Преподавателей</div>
            </div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon" style="background:rgba(16,185,129,0.1);">📁</div>
            <div>
                <div class="admin-stat-val" style="color:#10b981;"><?= $stats['projects'] ?></div>
                <div class="admin-stat-lbl">Проектов</div>
            </div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon" style="background:rgba(245,158,11,0.1);">🟢</div>
            <div>
                <div class="admin-stat-val" style="color:#f59e0b;"><?= $stats['online'] ?></div>
                <div class="admin-stat-lbl">Онлайн</div>
            </div>
        </div>
    </div>

    <!-- Flash messages -->
    <?php
    $__ok  = flash_get('success');
    $__err = flash_get('error');
    if ($__ok):  ?><div class="msg ok" style="margin-bottom:20px;"><?= e($__ok) ?></div><?php endif; ?>
    <?php if ($__err): ?><div class="msg error" style="margin-bottom:20px;"><?= e($__err) ?></div><?php endif; ?>
