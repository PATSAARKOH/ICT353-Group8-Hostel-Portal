<?php
/**
 * Session, Authentication Guard & Security Helpers
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Escape output safely for HTML rendering.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Store a one-time flash notification in session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type, // 'success', 'error', 'warning', 'info'
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash notification.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Generate or return the session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden CSRF input field for HTML forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify a submitted CSRF token against the session token.
 */
function verify_csrf_token(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Map a user role to its dashboard URL path.
 */
function dashboard_path_for_role(string $role): string
{
    $map = [
        'student' => 'public/dashboard_student.php',
        'manager' => 'public/dashboard_manager.php',
        'admin'   => 'public/dashboard_admin.php',
    ];

    return $map[$role] ?? 'public/index.php';
}

/**
 * Return true when a user session is active.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
}

/**
 * Return current authenticated user metadata from session, or null.
 */
function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    return [
        'user_id'    => (int) $_SESSION['user_id'],
        'full_name'  => (string) ($_SESSION['full_name'] ?? ''),
        'email'      => (string) ($_SESSION['email'] ?? ''),
        'role'       => (string) $_SESSION['role'],
        'student_id' => $_SESSION['student_id'] ?? null,
    ];
}

/**
 * Ensure the visitor is authenticated; otherwise redirect to login.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Please sign in to access this page.');
        header('Location: ' . app_url('public/login.php'));
        exit;
    }
}

/**
 * Ensure the authenticated user holds the required role (string or array).
 *
 * @param string|array<int, string> $role
 */
function require_role($role): void
{
    require_login();

    $allowed = is_array($role) ? $role : [$role];
    $userRole = (string) ($_SESSION['role'] ?? '');

    if (!in_array($userRole, $allowed, true)) {
        set_flash('error', 'Access denied: you do not have permission to view that section.');
        header('Location: ' . app_url(dashboard_path_for_role($userRole)));
        exit;
    }
}
