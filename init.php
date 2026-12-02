<?php
// Loaded at the top of every page: starts the session, connects to MySQL,
// and defines the small helper functions used across the project.

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

require __DIR__ . '/db.php';

const STATUSES   = ['Reported', 'Verified', 'In Progress', 'Resolved', 'Rejected'];
const SEVERITIES = ['Low', 'Medium', 'High'];

// Escape text before printing it in HTML (prevents XSS).
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function is_admin(): bool
{
    return ($_SESSION['role'] ?? '') === 'admin';
}

function redirect(string $url): void
{
    header("Location: $url");
    exit;
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Access denied: this page is for admins only.');
    }
}

// CSRF protection: every POST form carries this secret token.
function csrf_field(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $sent)) {
        http_response_code(400);
        exit('The form expired or the upload was too large. Go back, refresh the page and try again.');
    }
}

// A one-time message shown on the next page.
function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function status_badge(string $status): string
{
    $class = strtolower(str_replace(' ', '-', $status));
    return '<span class="badge status-' . e($class) . '">' . e($status) . '</span>';
}

function severity_badge(string $severity): string
{
    return '<span class="badge severity-' . e(strtolower($severity)) . '">' . e($severity) . '</span>';
}
