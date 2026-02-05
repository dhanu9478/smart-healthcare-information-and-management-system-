<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once 'csrf_token.php';

/**
 * Validate POST request with CSRF token.
 * If invalid, terminates script with error message.
 */
function validate_post_request() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        die("Method Not Allowed");
    }
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        die("Invalid CSRF token");
    }
}

/**
 * Sanitize input string safely.
 * @param string $input
 * @return string
 */
function sanitize_input($input) {
    return $input !== null ? trim(htmlspecialchars($input, ENT_QUOTES, 'UTF-8')) : '';
}

/**
 * Sanitize and validate email.
 * @param string $email
 * @return string|false
 */
function sanitize_email($email) {
    $email = filter_var(trim($email), FILTER_VALIDATE_EMAIL);
    return $email === false ? false : $email;
}

/**
 * Sanitize and validate integer.
 * @param mixed $int
 * @return int|false
 */
function sanitize_int($int) {
    return filter_var($int, FILTER_VALIDATE_INT);
}

/**
 * Sanitize and validate float.
 * @param mixed $float
 * @return float|false
 */
function sanitize_float($float) {
    return filter_var($float, FILTER_VALIDATE_FLOAT);
}

/**
 * Validate strong password.
 * Requires at least 8 characters, uppercase, lowercase, number, and symbol.
 * @param string $password
 * @return bool
 */
function validate_strong_password($password) {
    if (strlen($password) < 8) {
        return false;
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return false;
    }
    if (!preg_match('/[a-z]/', $password)) {
        return false;
    }
    if (!preg_match('/[0-9]/', $password)) {
        return false;
    }
    if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]/', $password)) {
        return false;
    }
    return true;
}

/**
 * Rate limiting function to prevent brute force attacks.
 * @param string $key Unique key for the action (e.g., 'login_' . $_SERVER['REMOTE_ADDR'])
 * @param int $max_attempts Maximum attempts allowed
 * @param int $time_window Time window in seconds
 * @return bool True if allowed, false if rate limited
 */
function rate_limit($key, $max_attempts = 5, $time_window = 300) {
    $cache_dir = 'cache';
    if (!is_dir($cache_dir)) {
        mkdir($cache_dir, 0755, true);
    }
    $cache_file = $cache_dir . '/rate_limit_' . md5($key) . '.txt';
    $current_time = time();

    if (file_exists($cache_file)) {
        $data = json_decode(file_get_contents($cache_file), true);
        if ($data['expires'] < $current_time) {
            // Reset if expired
            $data = ['attempts' => 0, 'expires' => $current_time + $time_window];
        }
    } else {
        $data = ['attempts' => 0, 'expires' => $current_time + $time_window];
    }

    $data['attempts']++;

    if ($data['attempts'] > $max_attempts) {
        return false; // Rate limited
    }

    file_put_contents($cache_file, json_encode($data));
    return true;
}

/**
 * Log user action for audit trail.
 * @param string $action
 * @param string $details
 */
function log_user_action($action, $details) {
    $log_dir = 'logs';
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    $log_file = $log_dir . '/audit.log';
    $timestamp = date('Y-m-d H:i:s');
    $user_id = $_SESSION['user_id'] ?? 'unknown';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    $log_entry = "[$timestamp] User: $user_id, IP: $ip, Action: $action, Details: $details\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}
?>
