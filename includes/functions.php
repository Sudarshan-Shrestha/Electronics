<?php
/** Format a number as USD currency, e.g. 899 -> $899.00 */
function money(float $amount): string {
    return '$' . number_format($amount, 2);
}

/** Store a one-time flash message shown on the next page load. */
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Pop and return the current flash message, if any. */
function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/** Render the flash message banner (call once per page, near the top). */
function render_flash(): void {
    $flash = get_flash();
    if ($flash) {
        $cls = $flash['type'] === 'error' ? 'flash flash-error' : 'flash flash-success';
        echo '<div class="' . $cls . '">' . h($flash['message']) . '</div>';
    }
}
