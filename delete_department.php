<?php
include 'auth.php';
check_role(['admin']);

include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['department_id'])) {
        $_SESSION['error'] = "Invalid request.";
        header('Location: view_departments.php');
        exit;
    }

    $department_id = intval($_POST['department_id']);

    $stmt = $conn->prepare("DELETE FROM departments WHERE department_id = ?");
    if (!$stmt) {
        $_SESSION['error'] = "Prepare failed: " . $conn->error;
        header('Location: view_departments.php');
        exit;
    }
    $stmt->bind_param("i", $department_id);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Department deleted successfully.";
    } else {
        $_SESSION['error'] = "Error deleting department: " . $stmt->error;
    }
    $stmt->close();

    header('Location: view_departments.php');
    exit;
} else {
    header('Location: view_departments.php');
    exit;
}
?>
