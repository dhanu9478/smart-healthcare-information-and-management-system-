<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'auth.php';
check_role(['admin', 'medical_records']);

include 'db_connect.php';
include 'csrf_token.php';
include 'utils.php';

$message = '';
$record_id = intval($_GET['record_id'] ?? 0);

if ($record_id <= 0) {
    die("Invalid record ID.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_post_request();
    $patient_id = sanitize_int($_POST['patient_id'] ?? 0);
    $doctor_id = sanitize_int($_POST['doctor_id'] ?? 0);
    $visit_date = sanitize_input($_POST['visit_date'] ?? '');
    // Convert HTML datetime-local format YYYY-MM-DDTHH:MM to DB format YYYY-MM-DD HH:MM:00
    if (!empty($visit_date)) {
        $visit_date = str_replace('T', ' ', $visit_date);
    }
    $diagnosis = sanitize_input($_POST['diagnosis'] ?? '');
    $treatment = sanitize_input($_POST['treatment'] ?? '');
    $notes = sanitize_input($_POST['notes'] ?? '');

    if (!$patient_id || !$doctor_id || $visit_date === '') {
        $message = "❌ Please fill in all required fields.";
    } else {
        $stmt = $conn->prepare("UPDATE medical_records SET patient_id = ?, doctor_id = ?, visit_date = ?, diagnosis = ?, treatment = ?, notes = ? WHERE record_id = ?");
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("iissssi", $patient_id, $doctor_id, $visit_date, $diagnosis, $treatment, $notes, $record_id);
        if ($stmt->execute()) {
            $_SESSION['message'] = "✅ Medical record updated successfully!";
            header("Location: view_medical_records.php");
            exit;
        } else {
            $message = "❌ Error updating record: " . $stmt->error;
        }
        $stmt->close();
    }
} else {
    $stmt = $conn->prepare("SELECT patient_id, doctor_id, visit_date, diagnosis, treatment, notes FROM medical_records WHERE record_id = ?");
    $stmt->bind_param("i", $record_id);
    $stmt->execute();
    $stmt->bind_result($patient_id, $doctor_id, $visit_date, $diagnosis, $treatment, $notes);
    if (!$stmt->fetch()) {
        die("Record not found.");
    }
    $stmt->close();
    // Format visit_date for HTML datetime-local value, if present
    if (!empty($visit_date)) {
        $visit_date = date('Y-m-d\TH:i', strtotime($visit_date));
    }
}

// Fetch patients and doctors for dropdowns
$patients_result = $conn->query("SELECT patient_id, name FROM patients ORDER BY name ASC");
$patients = [];
if ($patients_result) {
    while ($row = $patients_result->fetch_assoc()) {
        $patients[] = $row;
    }
}

$doctors_result = $conn->query("SELECT doctor_id, name FROM doctors ORDER BY name ASC");
$doctors = [];
if ($doctors_result) {
    while ($row = $doctors_result->fetch_assoc()) {
        $doctors[] = $row;
    }
}

ob_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Edit Medical Record - Hospital Management System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
</head>
<body>
    <h1>Edit Medical Record</h1>
    <?php if (!empty($message)): ?>
        <div class="<?php echo strpos($message, '❌') === 0 ? 'error-message' : 'success-message'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    <form method="POST" action="edit_medical_record.php?record_id=<?= $record_id ?>" class="form-card" style="display: flex; flex-direction: column; gap: 20px;">
        <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>" />
        <label for="patient_id" style="font-size: 1.2em; margin-bottom: 10px;">Patient</label>
        <select id="patient_id" name="patient_id" required style="font-size: 1.2em; padding: 6px;">
            <option value="">Select Patient</option>
            <?php foreach ($patients as $patient): ?>
                <option value="<?= $patient['patient_id'] ?>" <?= ($patient['patient_id'] == $patient_id) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($patient['name']) ?>
                </option>
            <?php endforeach; ?>
        </select><br />
        <label for="doctor_id" style="font-size: 1.2em; margin-bottom: 10px;">Doctor</label>
        <select id="doctor_id" name="doctor_id" required style="font-size: 1.2em; padding: 6px;">
            <option value="">Select Doctor</option>
            <?php foreach ($doctors as $doctor): ?>
                <option value="<?= $doctor['doctor_id'] ?>" <?= ($doctor['doctor_id'] == $doctor_id) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($doctor['name']) ?>
                </option>
            <?php endforeach; ?>
        </select><br />
        <label for="visit_date" style="font-size: 1.2em; margin-bottom: 10px;">Visit Date</label>
        <input type="datetime-local" id="visit_date" name="visit_date" value="<?= htmlspecialchars($visit_date) ?>" required style="font-size: 1.2em; padding: 6px;" />
        <label for="diagnosis" style="font-size: 1.2em; margin-bottom: 10px;">Diagnosis</label>
        <textarea id="diagnosis" name="diagnosis" rows="4" required style="font-size: 1.2em; padding: 6px;"> <?= htmlspecialchars($diagnosis) ?></textarea>
        <label for="treatment" style="font-size: 1.2em; margin-bottom: 10px;">Treatment</label>
        <textarea id="treatment" name="treatment" rows="3" style="font-size: 1.2em; padding: 6px;"><?= htmlspecialchars($treatment ?? '') ?></textarea>
        <label for="notes" style="font-size: 1.2em; margin-bottom: 10px;">Notes</label>
        <textarea id="notes" name="notes" rows="3" style="font-size: 1.2em; padding: 6px;"><?= htmlspecialchars($notes ?? '') ?></textarea>
        <button type="submit" class="btn-primary" style="font-size:1.5em; padding:12px;">Update Record</button>
    </form>
    <a href="view_medical_records.php">Back to Medical Records</a>
</body>
</html>

<?php
$page_title = "Edit Medical Record";
$page_content = ob_get_clean();
include __DIR__ . '/templates/layout.php';
?>
