<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'utils.php';
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_post_request();

    $user_id = intval($_POST['user_id']);
    $role_id = intval($_POST['role_id']);

    if (!$user_id || !$role_id) {
        die("Invalid user or role ID.");
    }

    $stmt = $conn->prepare("DELETE FROM user_roles WHERE user_id = ? AND role_id = ?");
    $stmt->bind_param("ii", $user_id, $role_id);
    if ($stmt->execute()) {
        // Log deletion
        $current_user_id = $_SESSION['user_id'] ?? null;
        if ($current_user_id) {
            $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, details) VALUES (?, ?, ?)");
            $action = "Deleted user role assignment";
            $details = "User ID: $user_id, Role ID: $role_id";
            $log_stmt->bind_param("iss", $current_user_id, $action, $details);
            $log_stmt->execute();
            $log_stmt->close();
        }
        header("Location: view_user_roles.php?message=deleted");
        exit;
    } else {
        die("Error deleting user role: " . $stmt->error);
    }
    $stmt->close();
} else {
    header("Location: view_user_roles.php");
    exit;
}
?>
