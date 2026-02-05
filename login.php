<?php

session_start();
include 'db_connect.php';
include 'auth.php';

include 'utils.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_method']) && $_POST['login_method'] === 'password') {
    // Rate limiting for login attempts
    $rate_limit_key = 'login_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!rate_limit($rate_limit_key, 5, 300)) { // 5 attempts per 5 minutes
        $error = "Too many login attempts. Please try again later.";
    } else {
        $username = sanitize_input($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$username || !$password) {
            $error = "Please enter username and password.";
        } else {
            $stmt = $conn->prepare("SELECT user_id, password_hash, role FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows === 1) {
                $stmt->bind_result($user_id, $password_hash, $role);
                $stmt->fetch();

                if (password_verify($password, $password_hash)) {
                    // Secure login with session regeneration
                    secure_login($user_id, $role);
                    $_SESSION['username'] = $username;

                    // Log successful login using new function
                    log_user_action("Login", "Username: $username");

                    header('Location: index.php');
                    exit;
                } else {
                    // Log failed login attempt
                    log_user_action("Failed login", "Username: $username - incorrect password");

                    $error = "Incorrect password. Please try again.";
                }
            } else {
                // Log failed login attempt - username not found
                log_user_action("Failed login", "Username: $username - not found");

                $error = "Username not found.";
            }
            $stmt->close();
        }
    }
}

ob_start();
?>

<div class="content-wrapper login-wrapper" data-aos="fade-up">
    <h1>Login</h1>
    <?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>
    <form method="POST" action="login.php" id="password-login-form">
        <input type="hidden" name="login_method" value="password" />
        <input type="text" name="username" id="username" placeholder="Username" required autocomplete="username" />
        <input type="password" name="password" placeholder="Enter password" required autocomplete="current-password" />
        <button type="submit" class="btn-primary">Login</button>
    </form>
</div>

<?php
$page_title = "Login - Hospital Management System";
$page_content = ob_get_clean();
include __DIR__ . '/templates/layout.php';
?>
