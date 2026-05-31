<?php
declare(strict_types=1);

/**
 * Динамический sitemap.xml для OkuSpace.
 * Содержит статические страницы + публичные профили студентов и публичные проекты.
 *
 * Доступ: /sitemap.xml (через RewriteRule в .htaccess) или напрямую /sitemap.php
 */

require_once __DIR__ . '/bootstrap.php';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600'); // кэш на 1 час

$scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? 'okuspace.kg';
$base   = $scheme . '://' . $host;
$today  = date('Y-m-d');

$urls = [
    ['loc' => '/index.php',       'priority' => '1.0', 'changefreq' => 'daily'],
    ['loc' => '/students.php',    'priority' => '0.8', 'changefreq' => 'daily'],
    ['loc' => '/projects.php',    'priority' => '0.8', 'changefreq' => 'daily'],
    ['loc' => '/leaderboard.php', 'priority' => '0.7', 'changefreq' => 'daily'],
    ['loc' => '/gallery.php',     'priority' => '0.7', 'changefreq' => 'weekly'],
    ['loc' => '/deutsch.php',     'priority' => '0.7', 'changefreq' => 'weekly'],
    ['loc' => '/group.php',       'priority' => '0.6', 'changefreq' => 'monthly'],
    ['loc' => '/help_board.php',  'priority' => '0.6', 'changefreq' => 'daily'],
    ['loc' => '/premium.php',     'priority' => '0.5', 'changefreq' => 'monthly'],
    ['loc' => '/login.php',       'priority' => '0.4', 'changefreq' => 'yearly'],
    ['loc' => '/register.php',    'priority' => '0.4', 'changefreq' => 'yearly'],
];

// Публичные проекты
try {
    $projects = db_all(
        "SELECT id, updated_at FROM projects
         WHERE is_public = 1 AND status NOT IN ('draft', 'rejected')
         ORDER BY updated_at DESC LIMIT 500"
    );
    foreach ($projects as $p) {
        $urls[] = [
            'loc'        => '/project_view.php?id=' . (int) $p['id'],
            'priority'   => '0.6',
            'changefreq' => 'monthly',
            'lastmod'    => $p['updated_at'] ? date('Y-m-d', strtotime((string) $p['updated_at'])) : $today,
        ];
    }
} catch (\Throwable) { /* ignore */ }

// Профили студентов
try {
    $students = db_all(
        "SELECT u.id, u.last_seen
         FROM users u
         WHERE u.role = 'student'
         ORDER BY u.id ASC LIMIT 500"
    );
    foreach ($students as $s) {
        $urls[] = [
            'loc'        => '/student.php?id=' . (int) $s['id'],
            'priority'   => '0.5',
            'changefreq' => 'monthly',
            'lastmod'    => $s['last_seen'] ? date('Y-m-d', strtotime((string) $s['last_seen'])) : $today,
        ];
    }
} catch (\Throwable) { /* ignore */ }

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo "  <url>\n";
    echo '    <loc>'        . htmlspecialchars($base . $u['loc'], ENT_XML1) . "</loc>\n";
    echo '    <lastmod>'    . ($u['lastmod'] ?? $today)                     . "</lastmod>\n";
    echo '    <changefreq>' . $u['changefreq']                              . "</changefreq>\n";
    echo '    <priority>'   . $u['priority']                                . "</priority>\n";
    echo "  </url>\n";
}
echo '</urlset>';
