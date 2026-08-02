<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Is anyone logged in at all? */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

/** Role of the current session, or null if logged out. */
function current_role(): ?string {
    return $_SESSION['role'] ?? null;
}

/** Send an unauthenticated visitor to the login page.
 *  $prefix is how many directories deep the calling file is
 *  (e.g. 'user/dashboard.php' passes '../').
 */
function require_login(string $prefix = ''): void {
    if (!is_logged_in()) {
        header('Location: ' . $prefix . 'login.php');
        exit;
    }
}

/** Restrict a page to a single role ('user' or 'admin'). */
function require_role(string $role, string $prefix = ''): void {
    require_login($prefix);
    if (current_role() !== $role) {
        header('Location: ' . $prefix . 'login.php');
        exit;
    }
}

/** Basic HTML-escaping shortcut for output. */
function h(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
