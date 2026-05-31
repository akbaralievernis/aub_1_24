<?php
declare(strict_types=1);

// ── Auth helpers ───────────────────────────────────────────────────────────

function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function currentUserId(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function currentUserRole(): string
{
    return (string) ($_SESSION['role'] ?? 'student');
}

function currentUserName(): string
{
    return (string) ($_SESSION['full_name'] ?? '');
}

function isTeacher(): bool
{
    return in_array(currentUserRole(), ['teacher', 'admin'], strict: true);
}

function isAdmin(): bool
{
    return currentUserRole() === 'admin';
}

function isStudent(): bool
{
    return currentUserRole() === 'student';
}

/** Get current user's UserRole enum (PHP 8.1+) */
function currentRole(): UserRole
{
    return UserRole::tryFrom(currentUserRole()) ?? UserRole::Student;
}

// ── Access guards ──────────────────────────────────────────────────────────

function requireAuth(): void
{
    if (!isLoggedIn()) {
        flash_set('error', 'Сначала войдите в аккаунт.');
        redirect('login.php');
    }
    // Update last_seen silently via nullsafe + try-catch
    try {
        db_query(
            sql: 'UPDATE users SET last_seen = NOW() WHERE id = ?',
            params: [currentUserId()],
        );
    } catch (\Throwable) { /* silently fail */ }
}

function requireTeacher(): void
{
    requireAuth();
    if (!isTeacher()) {
        flash_set('error', 'Доступ только для преподавателей.');
        redirect('dashboard.php');
    }
}

function requireAdmin(): void
{
    requireAuth();
    if (!isAdmin()) {
        flash_set('error', 'Доступ только для администраторов.');
        redirect('dashboard.php');
    }
}

// ── Login / Logout ─────────────────────────────────────────────────────────

function auth_login(array $user): void
{
    session_regenerate_id(delete_old_session: true);
    $_SESSION['user_id']   = (int) $user['id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role']      = $user['role'];
}

function auth_logout(): void
{
    session_unset();
    session_destroy();
}

// ── Rate limiting for login ────────────────────────────────────────────────

function auth_check_rate_limit(string $ip): bool
{
    $config   = require __DIR__ . '/config.php';
    $key      = "_rl_{$ip}";
    $attempts = (int) ($_SESSION[$key]['attempts'] ?? 0);
    $lastTime = (int) ($_SESSION[$key]['time'] ?? 0);
    $lockoutSeconds = $config['login_lockout_min'] * 60;

    // Reset after lockout period
    if ($attempts >= $config['login_max_attempts'] && (time() - $lastTime) > $lockoutSeconds) {
        unset($_SESSION[$key]);
        return true;
    }

    return $attempts < $config['login_max_attempts'];
}

function auth_record_attempt(string $ip): void
{
    $key = "_rl_{$ip}";
    $_SESSION[$key]['attempts'] = (int) ($_SESSION[$key]['attempts'] ?? 0) + 1;
    $_SESSION[$key]['time']     = time();
}

function auth_clear_attempts(string $ip): void
{
    unset($_SESSION["_rl_{$ip}"]);
}

function auth_remaining_lockout(string $ip): int
{
    $config  = require __DIR__ . '/config.php';
    $key     = "_rl_{$ip}";
    $elapsed = time() - (int) ($_SESSION[$key]['time'] ?? 0);
    return max(0, $config['login_lockout_min'] * 60 - $elapsed);
}
