<?php
include 'utils.php';
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_post_request();

    $patient_id = sanitize_int($_POST['patient_id']);
    $doctor_id = sanitize_int($_POST['doctor_id']);
    $appointment_date = sanitize_input($_POST['appointment_date']);
    $status = sanitize_input($_POST['status']);
    $notes = sanitize_input($_POST['notes']);

    if (!$patient_id || !$doctor_id || empty($appointment_date) || empty($status)) {
        $message = "❌ Invalid input data. Please check your entries.";
    } else {
        $stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, status, notes) VALUES (?, ?, ?, ?, ?)");
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("iisss", $patient_id, $doctor_id, $appointment_date, $status, $notes);

        if ($stmt->execute()) {
            // Regenerate CSRF token after successful insertion
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $new_appointment_id = $conn->insert_id;
            // If appointment is completed, redirect to add billing for this appointment
            if ($status === 'Completed') {
                header("Location: add_billing.php?appointment_id={$new_appointment_id}");
                exit;
            }
            $message = "✅ Appointment scheduled successfully!";

            // Log appointment addition
            $user_id = $_SESSION['user_id'] ?? null;
            if ($user_id) {
                $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, details) VALUES (?, ?, ?)");
                $action = "Scheduled new appointment";
                $details = "Patient ID: " . $patient_id . ", Doctor ID: " . $doctor_id . ", Date: " . $appointment_date;
                $log_stmt->bind_param("iss", $user_id, $action, $details);
                $log_stmt->execute();
                $log_stmt->close();
            }
        } else {
            $message = "❌ Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Fetch patients and doctors for dropdowns
$patients_result = $conn->query("SELECT patient_id, name FROM patients");
if (!$patients_result) {
    die("Error fetching patients: " . $conn->error);
}
$patients = [];
if ($patients_result) {
    while ($row = $patients_result->fetch_assoc()) {
        $patients[] = $row;
    }
}

$doctors_result = $conn->query("SELECT doctor_id, name FROM doctors");
if (!$doctors_result) {
    die("Error fetching doctors: " . $conn->error);
}
$doctors = [];
if ($doctors_result) {
    while ($row = $doctors_result->fetch_assoc()) {
        $doctors[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Schedule Appointment - Hospital Management System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@400;600&display=swap" rel="stylesheet" />
</head>
<body>
    <header class="header">
        <div class="container header-container">
            <div class="logo">
                <img src="assets/hospital_header.jpg" alt="Hospital Logo" />
                <span>Hospital Management System</span>
            </div>
            <nav class="nav">
                <ul>
                    <li><a href="index.php">Dashboard</a></li>
                    <li><a href="view_patients.php">Patients</a></li>
                    <li><a href="view_doctors.php">Doctors</a></li>
                    <li><a href="view_appointments.php" class="active">Appointments</a></li>
                </ul>
            </nav>
            <div class="menu-toggle" id="menu-toggle">&#9776;</div>
        </div>
    </header>

    <main class="container">
        <?php if (!empty($message)): ?>
            <div class="<?php echo strpos($message, '❌') === 0 ? 'error-message' : 'success-message'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        <h1 style="font-size: 2.5em; margin-bottom: 20px;">Schedule New Appointment</h1>
        <form action="add_appointment.php" method="POST" class="form-card" style="display: flex; flex-direction: column; gap: 20px; font-size: 1.5em;">
            <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>" />
            <label for="patient_id" style="font-size: 1.2em; margin-bottom: 10px;">Patient</label>
            <select name="patient_id" id="patient_id" required style="font-size: 1.2em; padding: 6px;">
                <option value="" disabled selected>Select Patient</option>
                <?php foreach ($patients as $patient): ?>
                    <option value="<?= htmlspecialchars($patient['patient_id']) ?>"><?= htmlspecialchars($patient['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="doctor_id" style="font-size: 1.2em; margin-bottom: 10px;">Doctor</label>
            <select name="doctor_id" id="doctor_id" required style="font-size: 1.2em; padding: 6px;">
                <option value="" disabled selected>Select Doctor</option>
                <?php foreach ($doctors as $doctor): ?>
                    <option value="<?= htmlspecialchars($doctor['doctor_id']) ?>"><?= htmlspecialchars($doctor['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="appointment_date" style="font-size: 1.2em; margin-bottom: 10px;">Appointment Date & Time</label>
            <input type="datetime-local" name="appointment_date" id="appointment_date" required style="font-size: 1.2em; padding: 6px;" />
            <label for="status" style="font-size: 1.2em; margin-bottom: 10px;">Status</label>
            <select name="status" id="status" required style="font-size: 1.2em; padding: 6px;">
                <option value="Scheduled" selected>Scheduled</option>
                <option value="Completed">Completed</option>
                <option value="Cancelled">Cancelled</option>
            </select>
            <label for="notes" style="font-size: 1.2em; margin-bottom: 10px;">Notes</label>
            <textarea name="notes" id="notes" rows="4" style="font-size: 1.2em; padding: 6px;"></textarea>
            <button type="submit" class="btn-primary" style="font-size: 1.5em; padding: 12px;">Schedule Appointment</button>
        </form>
        <a href="view_appointments.php" class="btn-link" style="display: block; font-size: 1.5em; margin-top: 20px;">View Appointments</a>
    </main>

    <footer class="footer">
        <div class="container footer-container">
            <p>&copy; <?= date('Y') ?> Hospital Management System. All rights reserved.</p>
        </div>
    </footer>

    <script>
        const menuToggle = document.getElementById('menu-toggle');
        const nav = document.querySelector('.nav');

        menuToggle.addEventListener('click', () => {
            nav.classList.toggle('active');
        });
    </script>
</body>
</html>
