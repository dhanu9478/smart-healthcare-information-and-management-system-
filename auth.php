<?php
if (session_status() === PHP_SESSION_NONE) {
    // Load environment settings for session security before starting session
    $env = parse_ini_file('.env');
    $session_secure = $env['SESSION_SECURE'] ?? false;
    $session_httponly = $env['SESSION_HTTPONLY'] ?? true;

    // Configure secure session settings before session_start()
    ini_set('session.cookie_secure', $session_secure ? '1' : '0');
    ini_set('session.cookie_httponly', $session_httponly ? '1' : '0');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_samesite', 'Strict');

    session_start();
}

/**
 * Check if the user is logged in.
 * Redirect to login page if not logged in.
 */
function check_login() {
    if (empty($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Check if the logged-in user has one of the allowed roles.
 * Redirect to unauthorized page or show error if not authorized.
 *
 * @param array $allowed_roles Array of allowed role names.
 */
function check_role(array $allowed_roles) {
    check_login();
    if (empty($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles)) {
        // You can customize this to redirect to an unauthorized page or show a message
        header('HTTP/1.1 403 Forbidden');
        echo "403 Forbidden - You do not have permission to access this page.";
        exit;
    }
}

/**
 * Secure login function with session regeneration.
 *
 * @param int $user_id
 * @param string $role
 */
function secure_login($user_id, $role) {
    // Regenerate session ID to prevent session fixation
    session_regenerate_id(true);

    $_SESSION['logged_in'] = true;
    $_SESSION['user_id'] = $user_id;
    $_SESSION['role'] = $role;
    $_SESSION['login_time'] = time();
}

/**
 * Logout function with session destruction.
 */
function secure_logout() {
    // Clear all session variables
    $_SESSION = [];

    // Destroy the session
    session_destroy();

    // Clear the session cookie
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
}
?>
