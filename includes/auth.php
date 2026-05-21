<?php
if (!defined('NOXARA')) { exit('No direct access'); }

/**
 * Authentication helpers (user + admin)
 */

function user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

function admin_id(): ?int
{
    return isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null;
}

function logged_in(): bool
{
    return user_id() !== null;
}

function admin_logged_in(): bool
{
    return admin_id() !== null;
}

function current_user(): ?array
{
    static $cached = null;
    if ($cached !== null) return $cached;
    $id = user_id();
    if (!$id) return null;
    $cached = db_fetch("SELECT * FROM users WHERE id = ? LIMIT 1", 'i', [$id]);
    return $cached;
}

function current_admin(): ?array
{
    static $cached = null;
    if ($cached !== null) return $cached;
    $id = admin_id();
    if (!$id) return null;
    $cached = db_fetch("SELECT * FROM admin_users WHERE id = ? LIMIT 1", 'i', [$id]);
    return $cached;
}

function require_login(): void
{
    if (!logged_in()) {
        flash_set('warning', 'Silakan login terlebih dahulu', 'Login Diperlukan');
        redirect('/auth/login.php');
    }
    $u = current_user();
    if (!$u) {
        session_destroy();
        redirect('/auth/login.php');
    }
    if ($u['status'] === 'blocked') {
        redirect('/errors/blocked.php');
    }
    if (maintenance_active() && !admin_logged_in()) {
        redirect('/errors/maintenance.php');
    }
}

function require_admin(): void
{
    if (!admin_logged_in()) {
        redirect('/admin/login.php');
    }
    $a = current_admin();
    if (!$a || $a['status'] !== 'active') {
        session_destroy();
        redirect('/admin/login.php');
    }
}

function require_role(array $roles): void
{
    require_admin();
    $a = current_admin();
    if (!in_array($a['role'], $roles, true)) {
        http_response_code(403);
        echo 'Akses ditolak. Role Anda tidak diizinkan.';
        exit;
    }
}

function login_user(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['_login_at'] = time();

    db_execute(
        "UPDATE users SET last_login_at = NOW(), last_login_ip = ?, failed_login_count = 0 WHERE id = ?",
        'si',
        [client_ip(), $userId]
    );

    db_execute(
        "INSERT INTO user_login_logs (user_id, ip_address, user_agent, status) VALUES (?, ?, ?, 'success')",
        'iss',
        [$userId, client_ip(), user_agent()]
    );

    db_execute(
        "INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent, last_activity_at)
         VALUES (?, ?, ?, ?, NOW())",
        'isss',
        [$userId, session_id(), client_ip(), user_agent()]
    );
}

function login_admin(int $adminId): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $adminId;
    $_SESSION['_admin_login_at'] = time();

    db_execute(
        "UPDATE admin_users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?",
        'si',
        [client_ip(), $adminId]
    );

    db_execute(
        "INSERT INTO admin_security_logs (admin_id, username, event, ip_address, user_agent)
         VALUES (?, (SELECT username FROM admin_users WHERE id = ?), 'login', ?, ?)",
        'iiss',
        [$adminId, $adminId, client_ip(), user_agent()]
    );
}

function logout_user(): void
{
    if ($id = user_id()) {
        db_execute("DELETE FROM user_sessions WHERE session_id = ?", 's', [session_id()]);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function logout_admin(): void
{
    if ($id = admin_id()) {
        db_execute(
            "INSERT INTO admin_security_logs (admin_id, username, event, ip_address, user_agent)
             VALUES (?, (SELECT username FROM admin_users WHERE id = ?), 'logout', ?, ?)",
            'iiss',
            [$id, $id, client_ip(), user_agent()]
        );
    }
    $_SESSION = [];
    session_destroy();
}

function check_login_locked(string $username): ?string
{
    $u = db_fetch("SELECT failed_login_count, locked_until FROM users WHERE username = ? OR email = ? OR phone = ? LIMIT 1",
        'sss', [$username, $username, $username]);
    if (!$u) return null;
    if (!empty($u['locked_until']) && strtotime($u['locked_until']) > time()) {
        $mins = ceil((strtotime($u['locked_until']) - time()) / 60);
        return "Akun terkunci. Coba lagi dalam {$mins} menit.";
    }
    return null;
}

function bump_failed_login(int $userId): void
{
    db_execute(
        "UPDATE users SET failed_login_count = failed_login_count + 1,
         locked_until = CASE WHEN failed_login_count + 1 >= ? THEN DATE_ADD(NOW(), INTERVAL ? MINUTE) ELSE locked_until END
         WHERE id = ?",
        'iii',
        [LOGIN_MAX_ATTEMPT, LOGIN_LOCK_MINUTES, $userId]
    );
}

function password_hash_make(string $plain): string
{
    return password_hash($plain, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
}

function password_verify_safe(string $plain, ?string $hash): bool
{
    if (!$hash) return false;
    return password_verify($plain, $hash);
}
