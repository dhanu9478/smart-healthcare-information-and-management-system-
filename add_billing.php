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
    $appointment_id = sanitize_int($_POST['appointment_id'] ?? 0);
    $patient_id = sanitize_int($_POST['patient_id']);
    $amount = sanitize_float($_POST['amount']);
    $billing_date = sanitize_input($_POST['billing_date']);
    // Normalize datetime-local to DB format (YYYY-MM-DD HH:MM:SS)
    if (!empty($billing_date) && strpos($billing_date, 'T') !== false) {
        $billing_date = str_replace('T', ' ', $billing_date);
    }
    $status = sanitize_input($_POST['status']);

    if (!$patient_id || !$amount || !$billing_date || !$status) {
        $message = "❌ Please fill in all required fields.";
    } else {
        // If an appointment is linked, enforce consistency: set patient_id from appointment and require it to be Completed
        if ($appointment_id > 0) {
            $ap_stmt = $conn->prepare("SELECT a.patient_id, a.appointment_date, a.status FROM appointments a WHERE a.appointment_id = ? LIMIT 1");
            if ($ap_stmt) {
                $ap_stmt->bind_param('i', $appointment_id);
                $ap_stmt->execute();
                $ap_stmt->bind_result($appt_patient_id, $appt_date, $appt_status);
                if ($ap_stmt->fetch()) {
                    $patient_id = intval($appt_patient_id);
                    // Use appointment date if billing_date wasn't manually set (already set earlier)
                    if (empty($billing_date) && !empty($appt_date)) {
                        $billing_date = $appt_date;
                    }
                    if ($appt_status !== 'Completed') {
                        $message = "❌ Billing can only be created for completed appointments.";
                    }
                } else {
                    $message = "❌ Appointment not found.";
                }
                $ap_stmt->close();
            }
        }
        // Ensure billing table has appointment_id column
        $col_check = $conn->query("SHOW COLUMNS FROM billing LIKE 'appointment_id'");
        if ($col_check && $col_check->num_rows === 0) {
            $conn->query("ALTER TABLE billing ADD COLUMN appointment_id INT DEFAULT NULL");
        }
        if ($appointment_id > 0) {
            $stmt = $conn->prepare("INSERT INTO billing (appointment_id, patient_id, amount, billing_date, status) VALUES (?, ?, ?, ?, ?)");
        } else {
            $stmt = $conn->prepare("INSERT INTO billing (patient_id, amount, billing_date, status) VALUES (?, ?, ?, ?)");
        }
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        if ($appointment_id > 0) {
            $stmt->bind_param("iidss", $appointment_id, $patient_id, $amount, $billing_date, $status);
        } else {
            $stmt->bind_param("idss", $patient_id, $amount, $billing_date, $status);
        }
        if ($stmt->execute()) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            // After adding, verify appointment_id was stored (if provided)
            $new_bill_id = $conn->insert_id;
            if ($appointment_id > 0) {
                $check_stmt = $conn->prepare("SELECT appointment_id FROM billing WHERE bill_id = ? LIMIT 1");
                if ($check_stmt) {
                    $check_stmt->bind_param('i', $new_bill_id);
                    $check_stmt->execute();
                    $check_stmt->bind_result($stored_appointment_id);
                    $check_stmt->fetch();
                    $check_stmt->close();
                    if (empty($stored_appointment_id)) {
                        // Log and warn that appointment_id wasn't stored
                        log_user_action('Billing', "Failed to persist appointment_id={$appointment_id} for bill_id={$new_bill_id}");
                        $_SESSION['error'] = 'Billing created, but the appointment link was not saved. Please contact the administrator.';
                        header("Location: add_billing.php");
                        exit;
                    }
                }
            }
            // All good: redirect to receipt view so user can print or download PDF
            header("Location: billing_receipt.php?bill_id={$new_bill_id}");
            exit;
        } else {
            $message = "❌ Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Fetch patients for dropdown
$patients_result = $conn->query("SELECT patient_id, name FROM patients");
$patients = [];
if ($patients_result) {
    while ($row = $patients_result->fetch_assoc()) {
        $patients[] = $row;
    }
}

$col_check = $conn->query("SHOW COLUMNS FROM billing LIKE 'appointment_id'");
$hasAppointmentColumn = false;
if ($col_check && $col_check->num_rows === 1) {
    $hasAppointmentColumn = true;
}
if ($hasAppointmentColumn) {
    $billing_result = $conn->query("SELECT b.bill_id, b.appointment_id, p.name AS patient_name, b.amount, b.billing_date AS billing_date, b.status FROM billing b JOIN patients p ON b.patient_id = p.patient_id ORDER BY b.billing_date DESC");
} else {
    $billing_result = $conn->query("SELECT b.bill_id, p.name AS patient_name, b.amount, b.billing_date AS billing_date, b.status FROM billing b JOIN patients p ON b.patient_id = p.patient_id ORDER BY b.billing_date DESC");
}
$billings = [];
if ($billing_result) {
    while ($row = $billing_result->fetch_assoc()) {
        $billings[] = $row;
    }
}

// Fetch completed appointments for the Appointment dropdown
$show_all = !empty($_GET['show_all']);
// By default show only completed appointments suitable for billing. If show_all is true, fetch all (including Scheduled/Pending) for reference.
if ($show_all) {
    $appointments_result = $conn->query("SELECT a.appointment_id, a.patient_id, a.doctor_id, p.name AS patient_name, d.name AS doctor_name, a.appointment_date, a.status FROM appointments a JOIN patients p ON a.patient_id = p.patient_id JOIN doctors d ON a.doctor_id = d.doctor_id ORDER BY a.appointment_date DESC");
} else {
    $appointments_result = $conn->query("SELECT a.appointment_id, a.patient_id, a.doctor_id, p.name AS patient_name, d.name AS doctor_name, a.appointment_date, a.status FROM appointments a JOIN patients p ON a.patient_id = p.patient_id JOIN doctors d ON a.doctor_id = d.doctor_id WHERE a.status = 'Completed' ORDER BY a.appointment_date DESC");
}
$appointments = [];
$appointments_count = 0;
if ($appointments_result) {
    $appointments_count = $appointments_result->num_rows;
    while ($row = $appointments_result->fetch_assoc()) {
        $appointments[] = $row;
    }
} else {
    $appointments_count = 0;
}

// Fetch counts by status for helpful UI: Completed / Scheduled / Cancelled
$status_counts = [];
$status_res = $conn->query("SELECT status, COUNT(*) AS cnt FROM appointments GROUP BY status");
if ($status_res) {
    while ($r = $status_res->fetch_assoc()) {
        $status_counts[$r['status']] = $r['cnt'];
    }
}
if ($appointments_result) {
    while ($row = $appointments_result->fetch_assoc()) {
        $appointments[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Billing - Hospital Management System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@400;600&display=swap" rel="stylesheet" />
    <style>
        /* Styling and animations similar to medical records */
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
        input, select, button {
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
    <?php if (!empty($_SESSION['message'])): ?>
        <div class="success-message"><?php echo htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?></div>
    <?php endif; ?>
    <?php if (!empty($_SESSION['error'])): ?>
        <div class="error-message"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    <h1>Billing</h1>
    <form action="add_billing.php" method="POST" class="form-card" style="display: flex; flex-direction: column; gap: 20px;">
        <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>" />
        <label for="appointment_id" style="font-size: 1.2em; margin-bottom: 10px;">Linked Appointment (optional)</label>
        <div style="display:flex; gap:10px; align-items:center;">
            <select name="appointment_id" id="appointment_id" style="font-size: 1.2em; padding: 6px; flex: 1;">
                <option value="" selected>-- None --</option>
                <?php foreach ($appointments as $appt): ?>
                    <option value="<?= htmlspecialchars($appt['appointment_id']) ?>" data-patient-id="<?= htmlspecialchars($appt['patient_id']) ?>" data-patient-name="<?= htmlspecialchars($appt['patient_name']) ?>" data-doctor-name="<?= htmlspecialchars($appt['doctor_name']) ?>" data-appt-date="<?= htmlspecialchars($appt['appointment_date']) ?>" data-status="<?= htmlspecialchars($appt['status']) ?>"><?= htmlspecialchars($appt['appointment_date']) ?> - <?= htmlspecialchars($appt['patient_name']) ?> (Dr. <?= htmlspecialchars($appt['doctor_name']) ?>) - <?= htmlspecialchars($appt['status']) ?></option>
                <?php endforeach; ?>
            </select>
            <div style="white-space:nowrap; font-size:0.9em; color:#444;">
                <?php if ($appointments_count === 0): ?>
                    <div>No completed appointments found.</div>
                    <a href="view_appointments.php" class="btn-link">Create or update appointments</a>
                <?php else: ?>
                    <div><?= htmlspecialchars($appointments_count) ?> appointment<?= $appointments_count > 1 ? 's' : '' ?> available.</div>
                <?php endif; ?>
                <div style="margin-top:6px;">
                    <a href="add_billing.php?show_all=<?= $show_all ? '0' : '1' ?>" class="btn-link"><?= $show_all ? 'Show only Completed' : 'Show all' ?></a>
                </div>
                <div style="margin-top:6px; font-size:0.85em; color:#666;">
                    <?= isset($status_counts['Completed']) ? htmlspecialchars($status_counts['Completed']) . ' Completed' : '0 Completed' ?>
                    &nbsp;|&nbsp;
                    <?= isset($status_counts['Scheduled']) ? htmlspecialchars($status_counts['Scheduled']) . ' Scheduled' : '0 Scheduled' ?>
                    &nbsp;|&nbsp;
                    <?= isset($status_counts['Cancelled']) ? htmlspecialchars($status_counts['Cancelled']) . ' Cancelled' : '0 Cancelled' ?>
                </div>
            </div>
        </div>
        <script>
            // If the page was opened with an appointment_id query parameter, pre-select it
            (function() {
                try {
                    const params = new URLSearchParams(window.location.search);
                    const appointmentId = params.get('appointment_id');
                    if (appointmentId) {
                        const apptSelect = document.getElementById('appointment_id');
                        apptSelect.value = appointmentId;
                        apptSelect.dispatchEvent(new Event('change'));
                    }
                } catch (e) {
                    // ignore
                }
            })();
        </script>
        <label for="patient_id" style="font-size: 1.2em; margin-bottom: 10px;">Patient</label>
        <select name="patient_id" id="patient_id" required style="font-size: 1.2em; padding: 6px;">
            <option value="" disabled selected>Select Patient</option>
            <?php foreach ($patients as $patient): ?>
                <option value="<?= htmlspecialchars($patient['patient_id']) ?>"><?= htmlspecialchars($patient['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="amount" style="font-size: 1.2em; margin-bottom: 10px;">Amount</label>
        <input type="number" step="0.01" name="amount" id="amount" required style="font-size: 1.2em; padding: 6px;" />
        <label for="billing_date" style="font-size: 1.2em; margin-bottom: 10px;">Billing Date</label>
        <input type="datetime-local" name="billing_date" id="billing_date" required style="font-size: 1.2em; padding: 6px;" />
        <label for="status" style="font-size: 1.2em; margin-bottom: 10px;">Status</label>
        <select name="status" id="status" required style="font-size: 1.2em; padding: 6px;">
            <option value="" disabled selected>Select Status</option>
            <option value="Paid">Paid</option>
            <option value="Pending">Pending</option>
            <option value="Cancelled">Cancelled</option>
        </select>
        <script>
            (function() {
                const apptSelect = document.getElementById('appointment_id');
                const patientSelect = document.getElementById('patient_id');
                const billingDate = document.getElementById('billing_date');
                if (!apptSelect) return;
                apptSelect.addEventListener('change', function (e) {
                    const option = e.target.selectedOptions[0];
                    if (!option || !option.value) return;
                    const pid = option.dataset.patientId;
                    const apptDate = option.dataset.apptDate;
                    // Set patient select
                    if (pid) {
                        const opt = Array.from(patientSelect.options).find(o => o.value == pid);
                        if (opt) {
                            patientSelect.value = pid;
                        }
                    }
                    // Set billing date to appointment date (convert to datetime-local format)
                    if (apptDate && billingDate) {
                        let dt = new Date(apptDate);
                        const pad = n => n.toString().padStart(2, '0');
                        const local = dt.getFullYear() + '-' + pad(dt.getMonth()+1) + '-' + pad(dt.getDate()) + 'T' + pad(dt.getHours()) + ':' + pad(dt.getMinutes());
                        billingDate.value = local;
                    }
                });
                // Prevent form submission if selected appointment is not Completed
                const frm = document.querySelector('form');
                if (frm) {
                    frm.addEventListener('submit', function (ev) {
                        const sel = document.getElementById('appointment_id');
                        const opt = sel.selectedOptions[0];
                        if (opt && opt.value) {
                            const status = opt.dataset.status || '';
                            if (status.toLowerCase() !== 'completed') {
                                ev.preventDefault();
                                alert('Billing can only be created for completed appointments. Please choose a completed appointment or change the appointment status.');
                                return false;
                            }
                        }
                    });
                }
            })();
        </script>
        <button type="submit" class="btn-primary" style="font-size: 1.5em; padding: 12px;">Add Billing Record</button>
    </form>

    <h2>Existing Billing Records</h2>
    <table>
        <thead>
            <tr>
                <th>Patient</th>
                <th>Amount</th>
                <th>Billing Date</th>
                <th>Status</th>
                <th>Appointment</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($billings as $billing): ?>
            <tr>
                <td><?= htmlspecialchars($billing['patient_name']) ?></td>
                <td><?= htmlspecialchars(number_format((float)$billing['amount'], 2)) ?></td>
                <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($billing['billing_date']))) ?></td>
                <td><?= htmlspecialchars($billing['status']) ?></td>
                <td>
                        <?php if (isset($billing['appointment_id']) && !empty($billing['appointment_id'])): ?>
                            <a href="view_appointments.php?appointment_id=<?= htmlspecialchars($billing['appointment_id']) ?>" target="_blank">Appt #<?= htmlspecialchars($billing['appointment_id']) ?></a>
                        <?php else: ?>
                            <span class="muted">None</span>
                        <?php endif; ?>
                </td>
                <td>
                    <a href="billing_receipt.php?bill_id=<?= htmlspecialchars($billing['bill_id']) ?>" class="btn-link" target="_blank" style="margin-right:10px;">Receipt</a>
                    <a href="billing_receipt.php?bill_id=<?= htmlspecialchars($billing['bill_id']) ?>" class="btn-link" target="_blank" style="margin-right:10px;">Print/PDF</a>
                    <form method="POST" action="delete_billing.php" style="display:inline-block;margin:0;padding:0;" onsubmit="return confirm('Are you sure you want to delete this billing record? This action cannot be undone.');">
                        <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>" />
                        <input type="hidden" name="bill_id" value="<?= htmlspecialchars($billing['bill_id']) ?>" />
                        <button type="submit" style="background:#dc3545;border:none;color:#fff;padding:6px 10px;border-radius:4px;cursor:pointer;">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
