<?php
include 'auth.php';

check_role(['admin', 'doctor', 'nurse', 'receptionist']);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';
include 'csrf_token.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$sql = "SELECT a.appointment_id, p.name AS patient_name, d.name AS doctor_name, a.appointment_date, a.status, a.notes
        FROM appointments a
        JOIN patients p ON a.patient_id = p.patient_id
        JOIN doctors d ON a.doctor_id = d.doctor_id
        ORDER BY a.appointment_date DESC";
$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Database Query Failed: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Appointments</title>
    <link rel="stylesheet" href="style.css" />
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f0f4f8;
            animation: fadeIn 1s ease-in;
            font-size: 20px;
        }
        h1, h2 {
            color: #333;
            font-size: 2.5em;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            animation: fadeIn 1s ease-in;
        }
        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
            font-size: 1.2em;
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
        #searchInput {
            width: 100%;
            padding: 8px;
            margin-bottom: 10px;
            font-size: 1.5em;
        }
        button.btn-danger {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1.2em;
        }
    </style>
    <script>
        function searchAppointments() {
            const query = document.getElementById('searchInput').value.toLowerCase();
            const rows = document.querySelectorAll('#appointmentsTable tbody tr');
            rows.forEach(row => {
                const patient = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
                const doctor = row.querySelector('td:nth-child(3)').textContent.toLowerCase();
                const status = row.querySelector('td:nth-child(5)').textContent.toLowerCase();
                if (patient.includes(query) || doctor.includes(query) || status.includes(query)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }
    </script>
</head>
<body>
    <?php if (!empty($_SESSION['message'])): ?>
        <div class="success-message"><?php echo htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?></div>
    <?php endif; ?>
    <?php if (!empty($_SESSION['error'])): ?>
        <div class="error-message"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    <h2>Appointment Records</h2>
    <input type="text" id="searchInput" oninput="searchAppointments()" placeholder="Search by patient, doctor, or status..." />
    <table id="appointmentsTable">
        <thead>
            <tr>
                <th>Appointment ID</th>
                <th>Patient</th>
                <th>Doctor</th>
                <th>Date & Time</th>
                <th>Status</th>
                <th>Notes</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = mysqli_fetch_assoc($result)): ?>
            <tr>
                <td><?= htmlspecialchars($row['appointment_id']) ?></td>
                <td><?= htmlspecialchars($row['patient_name']) ?></td>
                <td><?= htmlspecialchars($row['doctor_name']) ?></td>
                <td><?= htmlspecialchars($row['appointment_date']) ?></td>
                <td><?= htmlspecialchars($row['status']) ?></td>
                <td><?= nl2br(htmlspecialchars($row['notes'])) ?></td>
                <td>
                    <form action="delete_appointment.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this appointment?');" style="display:inline-block;">
                        <input type="hidden" name="id" value="<?= htmlspecialchars($row['appointment_id']) ?>" />
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>" />
                        <button type="submit" class="btn-danger">Delete</button>
                    </form>
                    <?php if ($row['status'] === 'Completed'): ?>
                        <a href="add_billing.php?appointment_id=<?= htmlspecialchars($row['appointment_id']) ?>" style="margin-left:10px; color:#007bff; font-weight:bold;">Create Billing</a>
                    <?php else: ?>
                        <form action="update_appointment_status.php" method="POST" style="display:inline-block; margin-left:10px;">
                            <input type="hidden" name="appointment_id" value="<?= htmlspecialchars($row['appointment_id']) ?>" />
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>" />
                            <input type="hidden" name="new_status" value="Completed" />
                            <button type="submit" class="btn-link">Mark Completed</button>
                        </form>
                    <?php endif; ?>
                    <a href="edit_appointment.php?appointment_id=<?= htmlspecialchars($row['appointment_id']) ?>" style="margin-left:10px; color:#28a745; font-weight:bold;">Edit</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</body>
</html>
