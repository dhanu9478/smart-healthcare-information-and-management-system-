<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctor_id = isset($_POST['doctor_id']) ? intval($_POST['doctor_id']) : 0;

    if ($doctor_id > 0) {
        $stmt = $conn->prepare("DELETE FROM doctors WHERE doctor_id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $doctor_id);
            try {
                if ($stmt->execute()) {
                    $stmt->close();
                    $_SESSION['message'] = "Doctor deleted successfully.";
                    header("Location: view_doctors.php");
                    exit();
                } else {
                    $error = "Error deleting doctor: " . $stmt->error;
                }
            } catch (mysqli_sql_exception $e) {
                if (strpos($e->getMessage(), 'foreign key constraint') !== false) {
                    $error = "Cannot delete doctor because there are related records. Please delete related records first.";
                } else {
                    $error = "Error deleting doctor: " . $e->getMessage();
                }
            }
        } else {
            $error = "Prepare failed: " . $conn->error;
        }
    } else {
        $error = "Invalid doctor ID.";
    }
} else {
    $error = "Invalid request method.";
}

if (isset($error)) {
    $_SESSION['error'] = $error;
    header("Location: view_doctors.php");
    exit();
}
?>
