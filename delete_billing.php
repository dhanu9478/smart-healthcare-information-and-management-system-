<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'utils.php';
include 'db_connect.php';

// Only accept POST and validate CSRF
validate_post_request();

$bill_id = intval($_POST['bill_id'] ?? 0);

if (!$bill_id) {
    $_SESSION['error'] = 'Invalid billing id.';
    header('Location: add_billing.php');
    exit;
}

// Delete billing record
$stmt = $conn->prepare("DELETE FROM billing WHERE bill_id = ?");
if (!$stmt) {
    $_SESSION['error'] = 'Database prepare failed: ' . $conn->error;
    header('Location: add_billing.php');
    exit;
}
$stmt->bind_param('i', $bill_id);
try {
    if ($stmt->execute()) {
        // Log deletion into logs table if available
        $current_user_id = $_SESSION['user_id'] ?? null;
        if ($current_user_id) {
            $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, details) VALUES (?, ?, ?)");
            if ($log_stmt) {
                $action = 'Deleted billing record';
                $details = "Bill ID: $bill_id";
                $log_stmt->bind_param('iss', $current_user_id, $action, $details);
                $log_stmt->execute();
                $log_stmt->close();
            }
        }
        $_SESSION['message'] = 'Billing record deleted successfully.';
        header('Location: add_billing.php');
        exit;
    } else {
        $_SESSION['error'] = 'Error deleting billing record: ' . $stmt->error;
        header('Location: add_billing.php');
        exit;
    }
} catch (mysqli_sql_exception $e) {
    $_SESSION['error'] = 'Error deleting billing record: ' . $e->getMessage();
    header('Location: add_billing.php');
    exit;
}

?>