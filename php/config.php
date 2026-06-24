<?php
/* ============================================================
   The Royal Suites — Admin Panel
   php/config.php  ·  Database & app configuration
   ============================================================ */

define('DB_HOST', '127.0.0.1:3307');
define('DB_NAME', 'royal_suites');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'The Royal Suites');
define('SESSION_NAME', 'rs_admin_session');

/* ── PDO connection ───────────────────────────────────────── */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

/* ── Session bootstrap ────────────────────────────────────── */
function boot_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/* ── Auth helpers ─────────────────────────────────────────── */
function current_admin(): ?array {
    boot_session();
    return $_SESSION['admin'] ?? null;
}

function current_guest(): ?array {
    boot_session();
    return $_SESSION['guest'] ?? null;
}

function is_logged_in(): bool {
    return current_admin() !== null;
}

function is_guest_logged_in(): bool {
    return current_guest() !== null;
}

function guest_cookie_name(): string {
    return 'rs_guest_remember';
}

function remember_guest(array $guest): void {
    if (empty($guest['remember_token'])) {
        return;
    }

    $cookie_value = $guest['id'] . ':' . $guest['remember_token'];
    setcookie(guest_cookie_name(), $cookie_value, [
        'expires' => time() + (60 * 60 * 24 * 30),
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function clear_guest_remember_cookie(): void {
    setcookie(guest_cookie_name(), '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function guest_from_remember_cookie(): ?array {
    boot_session();

    if (!empty($_SESSION['guest'])) {
        return $_SESSION['guest'];
    }

    $cookie = $_COOKIE[guest_cookie_name()] ?? '';
    if (!str_contains($cookie, ':')) {
        return null;
    }

    [$guest_id, $token] = explode(':', $cookie, 2);
    $guest_id = (int) $guest_id;
    $token = trim($token);

    if ($guest_id <= 0 || $token === '') {
        return null;
    }

    try {
        $stmt = db()->prepare(
            "SELECT id, full_name, email, phone, password_hash, remember_token_hash, remember_token_expires_at
             FROM guests
             WHERE id = ?
             LIMIT 1"
        );
        $stmt->execute([$guest_id]);
        $guest = $stmt->fetch();

        if (
            !$guest ||
            empty($guest['remember_token_hash']) ||
            empty($guest['remember_token_expires_at']) ||
            strtotime($guest['remember_token_expires_at']) < time() ||
            !password_verify($token, $guest['remember_token_hash'])
        ) {
            return null;
        }

        $_SESSION['guest'] = [
            'id' => $guest['id'],
            'full_name' => $guest['full_name'],
            'email' => $guest['email'],
            'phone' => $guest['phone'],
        ];

        return $_SESSION['guest'];
    } catch (Exception $e) {
        return null;
    }
}

function login_guest(array $guest, bool $remember = false): void {
    session_regenerate_id(true);
    $_SESSION['guest'] = [
        'id' => $guest['id'],
        'full_name' => $guest['full_name'],
        'email' => $guest['email'],
        'phone' => $guest['phone'],
    ];

    if ($remember) {
        remember_guest($guest);
    }
}

function logout_guest(): void {
    unset($_SESSION['guest']);
    clear_guest_remember_cookie();
}

function is_super_admin(): bool {
    $admin = current_admin();
    return $admin && $admin['role'] === 'super_admin';
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_guest_login(): void {
    if (!is_guest_logged_in()) {
        if (!guest_from_remember_cookie()) {
            header('Location: login.php?tab=guest');
            exit;
        }
    }
}

function require_super_admin(): void {
    require_login();
    if (!is_super_admin()) {
        header('Location: dashboard.php?error=unauthorized');
        exit;
    }
}

/* ── Flash messages ───────────────────────────────────────── */
function flash(string $type, string $message): void {
    boot_session();
    $_SESSION['flash'] = compact('type', 'message');
}

function get_flash(): ?array {
    boot_session();
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/* ── CSRF ─────────────────────────────────────────────────── */
function csrf_token(): string {
    boot_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf(): void {
    boot_session();
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }
}

/* ── Utility ──────────────────────────────────────────────── */
function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function initials(string $name): string {
    $parts = explode(' ', trim($name));
    $i = strtoupper(substr($parts[0] ?? '', 0, 1));
    $i .= strtoupper(substr($parts[1] ?? '', 0, 1));
    return $i;
}

function avatar_class(string $role): string {
    return $role === 'super_admin' ? 'avatar-gold' : 'avatar-blue';
}

function status_pill(string $status): string {
    $map = [
        'pending'   => 'pill-pending',
        'approved'  => 'pill-approved',
        'rejected'  => 'pill-rejected',
        'checked_in'=> 'pill-approved',
    ];
    $cls = $map[$status] ?? 'pill-pending';
    return '<span class="pill ' . $cls . '">' . h(ucfirst(str_replace('_',' ', $status))) . '</span>';
}

function role_pill(string $role): string {
    $cls   = $role === 'super_admin' ? 'pill-super' : 'pill-staff';
    $label = $role === 'super_admin' ? 'Super Admin' : 'Staff Admin';
    return '<span class="pill ' . $cls . '">' . $label . '</span>';
}
