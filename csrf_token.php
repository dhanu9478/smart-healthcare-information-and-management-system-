<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load CSRF secret from .env
$env = parse_ini_file('.env');
$csrf_secret = $env['CSRF_SECRET'] ?? 'default_secret_change_this';

/**
 * Generate a secure CSRF token using random_bytes.
 * @return string
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
}

/**
 * Get the current CSRF token.
 * @return string
 */
function get_csrf_token() {
    generate_csrf_token();
    return $_SESSION['csrf_token'];
}

/**
 * Validate the CSRF token with timing protection.
 * @param string $token
 * @return bool
 */
function validate_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }

    // Check if token is expired (e.g., 1 hour)
    if (isset($_SESSION['csrf_token_time']) && (time() - $_SESSION['csrf_token_time']) > 3600) {
        unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Regenerate CSRF token after successful form submission.
 */
function regenerate_csrf_token() {
    unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
    generate_csrf_token();
}
?>
