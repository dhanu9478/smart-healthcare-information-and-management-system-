<?php
include 'auth.php';
check_role(['admin']);

include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['role_id'])) {
        $_SESSION['error'] = "Invalid request.";
        header('Location: view_roles.php');
        exit;
    }

    $role_id = intval($_POST['role_id']);

    $stmt = $conn->prepare("DELETE FROM roles WHERE role_id = ?");
    if (!$stmt) {
        $_SESSION['error'] = "Prepare failed: " . $conn->error;
        header('Location: view_roles.php');
        exit;
    }
    $stmt->bind_param("i", $role_id);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Role deleted successfully.";
    } else {
        $_SESSION['error'] = "Error deleting role: " . $stmt->error;
    }
    $stmt->close();

    header('Location: view_roles.php');
    exit;
} else {
    header('Location: view_roles.php');
    exit;
}
?>
