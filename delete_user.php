<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'utils.php';
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_post_request();

    $user_id = intval($_POST['user_id']);

    if (!$user_id) {
        die("Invalid user ID.");
    }

    // Delete user roles first to avoid foreign key constraint
    $delete_roles_stmt = $conn->prepare("DELETE FROM user_roles WHERE user_id = ?");
    $delete_roles_stmt->bind_param("i", $user_id);
    $delete_roles_stmt->execute();
    $delete_roles_stmt->close();

    // Delete user
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    if ($stmt->execute()) {
        // Log deletion
        $current_user_id = $_SESSION['user_id'] ?? null;
        if ($current_user_id) {
            $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, details) VALUES (?, ?, ?)");
            $action = "Deleted user";
            $details = "User ID: $user_id";
            $log_stmt->bind_param("iss", $current_user_id, $action, $details);
            $log_stmt->execute();
            $log_stmt->close();
        }
        header("Location: view_users.php");
        exit;
    } else {
        die("Error deleting user: " . $stmt->error);
    }
    $stmt->close();
} else {
    header("Location: view_users.php");
    exit;
}
?>
