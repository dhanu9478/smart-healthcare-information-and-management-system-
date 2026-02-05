<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'auth.php';
check_role(['admin', 'medical_records']);

include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $record_id = intval($_POST['record_id'] ?? 0);
    if ($record_id > 0) {
        $stmt = $conn->prepare("DELETE FROM medical_records WHERE record_id = ?");
        $stmt->bind_param("i", $record_id);
        if ($stmt->execute()) {
            header("Location: view_medical_records.php?message=Record+deleted+successfully");
            exit;
        } else {
            die("Error deleting record: " . $stmt->error);
        }
    } else {
        die("Invalid record ID.");
    }
} else {
    die("Invalid request method.");
}
?>
