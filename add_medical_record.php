<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'csrf_token.php';
include 'db_connect.php';

$message = '';

// Handle form submission
include 'utils.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_post_request();

    $patient_id = sanitize_int($_POST['patient_id']);
    $doctor_id = sanitize_int($_POST['doctor_id']);
    $visit_date = sanitize_input($_POST['visit_date']);
    $diagnosis = sanitize_input($_POST['diagnosis']);
    $treatment = sanitize_input($_POST['treatment']);
    $notes = sanitize_input($_POST['notes']);

    if (!$patient_id || !$doctor_id || !$visit_date) {
        $message = "❌ Please fill in all required fields.";
    } else {
        $stmt = $conn->prepare("INSERT INTO medical_records (patient_id, doctor_id, visit_date, diagnosis, treatment, notes) VALUES (?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("iissss", $patient_id, $doctor_id, $visit_date, $diagnosis, $treatment, $notes);
        if ($stmt->execute()) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $message = "✅ Medical record added successfully!";
        } else {
            $message = "❌ Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Fetch patients and doctors for dropdowns
$patients_result = $conn->query("SELECT patient_id, name FROM patients");
$patients = [];
if ($patients_result) {
    while ($row = $patients_result->fetch_assoc()) {
        $patients[] = $row;
    }
}

$doctors_result = $conn->query("SELECT doctor_id, name FROM doctors");
$doctors = [];
if ($doctors_result) {
    while ($row = $doctors_result->fetch_assoc()) {
        $doctors[] = $row;
    }
}

// Fetch existing medical records
$records_result = $conn->query("SELECT mr.record_id, p.name AS patient_name, d.name AS doctor_name, mr.visit_date, mr.diagnosis, mr.treatment, mr.notes FROM medical_records mr JOIN patients p ON mr.patient_id = p.patient_id JOIN doctors d ON mr.doctor_id = d.doctor_id ORDER BY mr.visit_date DESC");
$records = [];
if ($records_result) {
    while ($row = $records_result->fetch_assoc()) {
        $records[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Medical Records - Hospital Management System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@400;600&display=swap" rel="stylesheet" />
    <style>
        /* Improved styling and simple animations */
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f0f4f8;
            animation: fadeIn 1s ease-in;
            font-size: 20px;
        }
        h1 {
            color: #333;
            font-size: 2.5em;
        }
        form {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            animation: slideDown 0.5s ease-out;
            font-size: 1.5em;
        }
        label {
            display: block;
            margin-top: 10px;
            font-weight: bold;
        }
        input, select, textarea, button {
            width: 100%;
            padding: 8px;
            margin-top: 5px;
            border-radius: 4px;
            border: 1px solid #ccc;
            box-sizing: border-box;
            font-size: 1.5em;
        }
        button {
            background-color: #007bff;
            color: white;
            border: none;
            margin-top: 15px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        button:hover {
            background-color: #0056b3;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            animation: fadeIn 1s ease-in;
            font-size: 1.2em;
        }
        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }
        th {
            background-color: #007bff;
            color: white;
        }
        tr:hover {
            background-color: #f1f1f1;
        }
        @keyframes fadeIn {
            from {opacity: 0;}
            to {opacity: 1;}
        }
        @keyframes slideDown {
            from {transform: translateY(-20px); opacity: 0;}
            to {transform: translateY(0); opacity: 1;}
        }
    </style>
</head>
<body>
    <?php if (!empty($message)): ?>
        <div class="<?php echo strpos($message, '❌') === 0 ? 'error-message' : 'success-message'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    <h1>Medical Records</h1>
    <form action="add_medical_record.php" method="POST" class="form-card" style="display: flex; flex-direction: column; gap: 20px;">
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
        <label for="visit_date" style="font-size: 1.2em; margin-bottom: 10px;">Visit Date</label>
        <input type="datetime-local" name="visit_date" id="visit_date" required style="font-size: 1.2em; padding: 6px;" />
        <label for="diagnosis" style="font-size: 1.2em; margin-bottom: 10px;">Diagnosis</label>
        <textarea name="diagnosis" id="diagnosis" rows="3" style="font-size: 1.2em; padding: 6px;"></textarea>
        <label for="treatment" style="font-size: 1.2em; margin-bottom: 10px;">Treatment</label>
        <textarea name="treatment" id="treatment" rows="3" style="font-size: 1.2em; padding: 6px;"></textarea>
        <label for="notes" style="font-size: 1.2em; margin-bottom: 10px;">Notes</label>
        <textarea name="notes" id="notes" rows="3" style="font-size: 1.2em; padding: 6px;"></textarea>
        <button type="submit" class="btn-primary" style="font-size: 1.5em; padding: 12px;">Add Record</button>
    </form>

    <h2>Existing Medical Records</h2>
    <table>
        <thead>
            <tr>
                <th>Patient</th>
                <th>Doctor</th>
                <th>Visit Date</th>
                <th>Diagnosis</th>
                <th>Treatment</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($records as $record): ?>
            <tr>
                <td><?= htmlspecialchars($record['patient_name']) ?></td>
                <td><?= htmlspecialchars($record['doctor_name']) ?></td>
                <td><?= htmlspecialchars($record['visit_date']) ?></td>
                <td><?= nl2br(htmlspecialchars($record['diagnosis'])) ?></td>
                <td><?= nl2br(htmlspecialchars($record['treatment'])) ?></td>
                <td><?= nl2br(htmlspecialchars($record['notes'])) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
