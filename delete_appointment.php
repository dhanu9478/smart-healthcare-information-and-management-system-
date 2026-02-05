<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';
include 'csrf_token.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['id']) && isset($_POST['csrf_token'])) {
        $id = (int) $_POST['id'];
        $csrf_token = $_POST['csrf_token'];

        if (!validate_csrf_token($csrf_token)) {
            die("Invalid CSRF token");
        }

        $stmt = $conn->prepare("DELETE FROM appointments WHERE appointment_id = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $stmt->close();

            // Reorder appointment_id to be sequential starting from 1
            $conn->query("SET @count = 0");
            $conn->query("UPDATE appointments SET appointment_id = (@count:=@count+1) ORDER BY appointment_id");

            // Reset auto-increment to max(appointment_id) + 1
            $result = $conn->query("SELECT MAX(appointment_id) AS max_id FROM appointments");
            $row = $result->fetch_assoc();
            $next_id = $row['max_id'] + 1;
            $conn->query("ALTER TABLE appointments AUTO_INCREMENT = $next_id");

            header("Location: view_appointments.php");
            exit();
        } else {
            echo "Error deleting appointment: " . $stmt->error;
        }
    } else {
        echo "Invalid request: ID or CSRF token not provided.";
    }
} else {
    echo "Invalid request method.";
}
?>
