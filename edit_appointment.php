<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'auth.php';
include 'csrf_token.php';
include 'db_connect.php';
include 'utils.php';

check_role(['admin', 'doctor', 'nurse', 'receptionist']);

$appointment_id = intval($_GET['appointment_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_post_request();
    $appointment_id = intval($_POST['appointment_id'] ?? 0);
    $patient_id = sanitize_int($_POST['patient_id'] ?? 0);
    $doctor_id = sanitize_int($_POST['doctor_id'] ?? 0);
    $appointment_date = sanitize_input($_POST['appointment_date'] ?? '');
    $status = sanitize_input($_POST['status'] ?? '');
    $notes = sanitize_input($_POST['notes'] ?? '');

    if (!$appointment_id || !$patient_id || !$doctor_id || empty($appointment_date) || empty($status)) {
        $_SESSION['error'] = 'Invalid input. Please check all required fields.';
        header('Location: edit_appointment.php?appointment_id=' . $appointment_id);
        exit;
    }

    $stmt = $conn->prepare("UPDATE appointments SET patient_id = ?, doctor_id = ?, appointment_date = ?, status = ?, notes = ? WHERE appointment_id = ?");
    if (!$stmt) {
        $_SESSION['error'] = 'Prepare failed: ' . $conn->error;
        header('Location: edit_appointment.php?appointment_id=' . $appointment_id);
        exit;
    }
    $stmt->bind_param('iisssi', $patient_id, $doctor_id, $appointment_date, $status, $notes, $appointment_id);
    if ($stmt->execute()) {
        // Log
        $user_id = $_SESSION['user_id'] ?? null;
        if ($user_id) {
            $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, details) VALUES (?, ?, ?)");
            if ($log_stmt) {
                $action = 'Updated appointment';
                $details = "Appointment ID: $appointment_id";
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
        header('Location: edit_appointment.php?appointment_id=' . $appointment_id);
        exit;
    }
}

if (!$appointment_id || $appointment_id <= 0) {
    $_SESSION['error'] = 'Invalid appointment ID.';
    header('Location: view_appointments.php');
    exit;
}

// Fetch appointment
$stmt = $conn->prepare("SELECT appointment_id, patient_id, doctor_id, appointment_date, status, notes FROM appointments WHERE appointment_id = ? LIMIT 1");
if (!$stmt) {
    $_SESSION['error'] = 'Prepare failed: ' . $conn->error;
    header('Location: view_appointments.php');
    exit;
}
$stmt->bind_param('i', $appointment_id);
$stmt->execute();
$stmt->bind_result($aid, $patient_id, $doctor_id, $appointment_date, $status, $notes);
if (!$stmt->fetch()) {
    $stmt->close();
    $_SESSION['error'] = 'Appointment not found.';
    header('Location: view_appointments.php');
    exit;
}
$stmt->close();

// For datetime-local input, convert to local format (YYYY-MM-DDTHH:MM)
$ap_dt_local = '';
if (!empty($appointment_date)) {
    $ap_dt_local = date('Y-m-d\TH:i', strtotime($appointment_date));
}

// Fetch patients and doctors for selects
$patients_res = $conn->query("SELECT patient_id, name FROM patients ORDER BY name");
$patients = [];
while ($r = $patients_res->fetch_assoc()) {
    $patients[] = $r;
}
$doctors_res = $conn->query("SELECT doctor_id, name FROM doctors ORDER BY name");
$doctors = [];
while ($r = $doctors_res->fetch_assoc()) {
    $doctors[] = $r;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Edit Appointment</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        form { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        label { display:block; margin-top:10px; font-weight:bold; }
        input, select, textarea { width:100%; padding:8px; margin-top:6px; border:1px solid #ccc; border-radius:4px; }
        button { padding:10px 14px; background:#007bff; color:white; border:none; border-radius:4px; margin-top:12px; }
    </style>
</head>
<body>
    <?php if (!empty($_SESSION['message'])): ?><div class="success-message"><?php echo htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?></div><?php endif; ?>
    <?php if (!empty($_SESSION['error'])): ?><div class="error-message"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div><?php endif; ?>

    <h1>Edit Appointment #<?= htmlspecialchars($appointment_id) ?></h1>
    <form action="edit_appointment.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>" />
        <input type="hidden" name="appointment_id" value="<?= htmlspecialchars($appointment_id) ?>" />
        <label for="patient_id">Patient</label>
        <select name="patient_id" id="patient_id" required>
            <?php foreach ($patients as $p): ?>
                <option value="<?= htmlspecialchars($p['patient_id']) ?>" <?= $p['patient_id'] == $patient_id ? 'selected' : '' ?>><?= htmlspecialchars($p['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="doctor_id">Doctor</label>
        <select name="doctor_id" id="doctor_id" required>
            <?php foreach ($doctors as $d): ?>
                <option value="<?= htmlspecialchars($d['doctor_id']) ?>" <?= $d['doctor_id'] == $doctor_id ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="appointment_date">Date & Time</label>
        <input type="datetime-local" name="appointment_date" id="appointment_date" value="<?= htmlspecialchars($ap_dt_local) ?>" required>
        <label for="status">Status</label>
        <select name="status" id="status" required>
            <option value="Scheduled" <?= $status === 'Scheduled' ? 'selected' : '' ?>>Scheduled</option>
            <option value="Completed" <?= $status === 'Completed' ? 'selected' : '' ?>>Completed</option>
            <option value="Cancelled" <?= $status === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
        </select>
        <label for="notes">Notes</label>
        <textarea name="notes" id="notes" rows="4"><?= htmlspecialchars($notes) ?></textarea>
        <button type="submit">Update Appointment</button>
    </form>
</body>
</html>
