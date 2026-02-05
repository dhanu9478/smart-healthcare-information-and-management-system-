<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'csrf_token.php';
include 'auth.php';
include 'db_connect.php';
include 'utils.php';

// Only allow authorized roles and POST
check_role(['admin', 'doctor', 'nurse', 'receptionist']);
validate_post_request();

$appointment_id = intval($_POST['appointment_id'] ?? 0);
$new_status = sanitize_input($_POST['new_status'] ?? '');

if (!$appointment_id || empty($new_status)) {
    $_SESSION['error'] = 'Invalid appointment id or status.';
    header('Location: view_appointments.php');
    exit;
}

// Only allow expected statuses
$allowed = ['Scheduled', 'Completed', 'Cancelled'];
if (!in_array($new_status, $allowed)) {
    $_SESSION['error'] = 'Invalid status value.';
    header('Location: view_appointments.php');
    exit;
}

$stmt = $conn->prepare("UPDATE appointments SET status = ? WHERE appointment_id = ?");
if (!$stmt) {
    $_SESSION['error'] = 'Prepare failed: ' . $conn->error;
    header('Location: view_appointments.php');
    exit;
}
$stmt->bind_param('si', $new_status, $appointment_id);
if ($stmt->execute()) {
    // Log the change
    $user_id = $_SESSION['user_id'] ?? null;
    if ($user_id) {
        $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, details) VALUES (?, ?, ?)");
        if ($log_stmt) {
            $action = 'Updated appointment status';
            $details = "Appointment ID: $appointment_id, New status: $new_status";
            $log_stmt->bind_param('iss', $user_id, $action, $details);
            $log_stmt->execute();
            $log_stmt->close();
        }
    }
    $_SESSION['message'] = 'Appointment updated successfully.';
    header('Location: view_appointments.php');
    exit;
} else {
    $_SESSION['error'] = 'Error updating appointment: ' . $stmt->error;
    header('Location: view_appointments.php');
    exit;
}

?>