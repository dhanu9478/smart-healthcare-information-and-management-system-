<?php
include 'auth.php';

echo "<!-- Debug: Logged in role: " . ($_SESSION['role'] ?? 'none') . " -->";

check_role(['admin', 'doctor', 'nurse', 'receptionist']);
include 'db_connect.php';

// Fetch appointment counts by status
$appointment_status_sql = "SELECT status, COUNT(*) as count FROM appointments GROUP BY status";
$appointment_status_result = $conn->query($appointment_status_sql);
$appointment_status_data = [];
if ($appointment_status_result) {
    while ($row = $appointment_status_result->fetch_assoc()) {
        $appointment_status_data[$row['status']] = $row['count'];
    }
}

// Fetch total patients count
$patient_count_sql = "SELECT COUNT(*) as count FROM patients";
$patient_count_result = $conn->query($patient_count_sql);
$patient_count = 0;
if ($patient_count_result) {
    $row = $patient_count_result->fetch_assoc();
    $patient_count = $row['count'];
}

// Fetch total doctors count
$doctor_count_sql = "SELECT COUNT(*) as count FROM doctors";
$doctor_count_result = $conn->query($doctor_count_sql);
$doctor_count = 0;
if ($doctor_count_result) {
    $row = $doctor_count_result->fetch_assoc();
    $doctor_count = $row['count'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reports - Hospital Management System</title>
    <link rel="stylesheet" href="style.css" />
</head>
<body>
    <div class="container">
        <h1>Hospital Reports</h1>

        <section>
            <h2>Appointment Status Summary</h2>
            <table>
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Count</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointment_status_data as $status => $count): ?>
                    <tr>
                        <td><?= htmlspecialchars($status) ?></td>
                        <td><?= htmlspecialchars($count) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section>
            <h2>Totals</h2>
            <ul>
                <li>Total Patients: <?= htmlspecialchars($patient_count) ?></li>
                <li>Total Doctors: <?= htmlspecialchars($doctor_count) ?></li>
            </ul>
        </section>
    </div>
</body>
</html>
