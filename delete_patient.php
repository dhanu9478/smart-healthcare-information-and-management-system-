<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_id = isset($_POST['patient_id']) ? intval($_POST['patient_id']) : 0;

if ($patient_id > 0) {
        $stmt = $conn->prepare("DELETE FROM patients WHERE patient_id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $patient_id);
            try {
                if ($stmt->execute()) {
                    $stmt->close();
                    // Reorder patient IDs to be sequential
                    $conn->query("SET FOREIGN_KEY_CHECKS = 0");
                    $result = $conn->query("SELECT patient_id FROM patients ORDER BY patient_id");
                    $ids = [];
                    while ($row = $result->fetch_assoc()) {
                        $ids[] = $row['patient_id'];
                    }
                    for ($i = 0; $i < count($ids); $i++) {
                        $new_id = $i + 1;
                        $old_id = $ids[$i];
                        $conn->query("UPDATE patients SET patient_id = $new_id WHERE patient_id = $old_id");
                        $conn->query("UPDATE appointments SET patient_id = $new_id WHERE patient_id = $old_id");
                        $conn->query("UPDATE medical_records SET patient_id = $new_id WHERE patient_id = $old_id");
                        $conn->query("UPDATE billing SET patient_id = $new_id WHERE patient_id = $old_id");
                    }
                    $conn->query("ALTER TABLE patients AUTO_INCREMENT = " . (count($ids) + 1));
                    $conn->query("SET FOREIGN_KEY_CHECKS = 1");
                    $_SESSION['message'] = "Patient deleted successfully.";
                    header("Location: view_patients.php");
                    exit();
                } else {
                    $error = "Error deleting patient: " . $stmt->error;
                }
            } catch (mysqli_sql_exception $e) {
                if (strpos($e->getMessage(), 'foreign key constraint') !== false) {
                    $error = "Cannot delete patient because there are related appointments. Please delete related appointments first.";
                } else {
                    $error = "Error deleting patient: " . $e->getMessage();
                }
            }
        } else {
            $error = "Prepare failed: " . $conn->error;
        }
    } else {
        $error = "Invalid patient ID.";
    }
} else {
    $error = "Invalid request method.";
}

if (isset($error)) {
    $_SESSION['error'] = $error;
    header("Location: view_patients.php");
    exit();
}
?>
