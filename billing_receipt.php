<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';
include 'utils.php';

$bill_id = intval($_GET['bill_id'] ?? 0);
if ($bill_id <= 0) {
    die('Invalid bill id');
}

// Check whether billing table has appointment_id column (some installations may not)
$column_check_res = $conn->query("SHOW COLUMNS FROM billing LIKE 'appointment_id'");
$has_appointment_id = ($column_check_res && $column_check_res->num_rows > 0);

if ($has_appointment_id) {
    $stmt = $conn->prepare("SELECT b.bill_id, b.appointment_id, b.amount, b.billing_date, b.status, p.patient_id, p.name AS patient_name, p.address AS patient_address, p.medical_history AS patient_history FROM billing b JOIN patients p ON b.patient_id = p.patient_id WHERE b.bill_id = ?");
} else {
    // Older DBs may not have appointment_id; select without it and set appointment_id to null later
    $stmt = $conn->prepare("SELECT b.bill_id, b.amount, b.billing_date, b.status, p.patient_id, p.name AS patient_name, p.address AS patient_address, p.medical_history AS patient_history FROM billing b JOIN patients p ON b.patient_id = p.patient_id WHERE b.bill_id = ?");
}
if (!$stmt) {
    die('Prepare failed: ' . $conn->error);
}
$stmt->bind_param('i', $bill_id);
$stmt->execute();
$patient_history = null;
$appointment_id = null;
if ($has_appointment_id) {
    $stmt->bind_result($bill_id, $appointment_id, $amount, $billing_date, $status, $patient_id, $patient_name, $patient_address, $patient_history);
} else {
    $appointment_id = null; // missing column; explicitly set to null
    $stmt->bind_result($bill_id, $amount, $billing_date, $status, $patient_id, $patient_name, $patient_address, $patient_history);
}
if (!$stmt->fetch()) {
    $stmt->close();
    die('Billing record not found');
}
$stmt->close();

// Format date/time for display
$display_date = htmlspecialchars(date('Y-m-d H:i', strtotime($billing_date)));
$display_amount = number_format((float)$amount, 2);

$appointment_linked = false;
// If bill references an appointment_id, fetch appointment details and prefer it
if (!empty($appointment_id)) {
    $appointment_linked = true;
    $a_stmt = $conn->prepare("SELECT a.appointment_date, d.name AS doctor_name FROM appointments a JOIN doctors d ON a.doctor_id = d.doctor_id WHERE a.appointment_id = ? LIMIT 1");
    if ($a_stmt) {
        $a_stmt->bind_param('i', $appointment_id);
        $a_stmt->execute();
        $a_stmt->bind_result($appt_date, $appt_doctor_name);
        $a_stmt->fetch();
        $a_stmt->close();
        if (!empty($appt_date)) {
            $recent_visit_date = $appt_date;
            $recent_doctor_name = $appt_doctor_name;
        }
    }
}

// Fetch latest medical record for the patient (latest visit) to include doctor and recent diagnosis
$recent_visit_date = null;
$recent_diagnosis = null;
$recent_treatment = null;
$recent_notes = null;
$recent_doctor_name = null;
$mr_stmt = $conn->prepare("SELECT mr.visit_date, mr.diagnosis, mr.treatment, mr.notes, d.name AS doctor_name FROM medical_records mr JOIN doctors d ON mr.doctor_id = d.doctor_id WHERE mr.patient_id = ? ORDER BY mr.visit_date DESC LIMIT 1");
if ($mr_stmt) {
    $mr_stmt->bind_param('i', $patient_id);
    $mr_stmt->execute();
    $mr_stmt->bind_result($recent_visit_date, $recent_diagnosis, $recent_treatment, $recent_notes, $recent_doctor_name);
    $mr_stmt->fetch();
    $mr_stmt->close();
}

// Also fetch the most recent appointment for the patient (if exists) and compare dates
$ap_stmt = $conn->prepare("SELECT a.appointment_date, d.name AS doctor_name FROM appointments a JOIN doctors d ON a.doctor_id = d.doctor_id WHERE a.patient_id = ? ORDER BY a.appointment_date DESC LIMIT 1");
if ($ap_stmt) {
    $ap_stmt->bind_param('i', $patient_id);
    $ap_stmt->execute();
    $ap_stmt->bind_result($appt_date, $appt_doctor_name);
    $ap_stmt->fetch();
    $ap_stmt->close();
}

// Choose the most recent between medical_records and appointment date for doctor
if (!empty($recent_visit_date) && !empty($appt_date)) {
    $recent_dt = strtotime($recent_visit_date);
    $appt_dt = strtotime($appt_date);
    if ($appt_dt > $recent_dt) {
        $recent_visit_date = $appt_date;
        $recent_doctor_name = $appt_doctor_name;
        $recent_diagnosis = null;
        $recent_treatment = null;
        $recent_notes = null;
    }
} elseif (empty($recent_visit_date) && !empty($appt_date)) {
    $recent_visit_date = $appt_date;
    $recent_doctor_name = $appt_doctor_name;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Billing Receipt #<?= htmlspecialchars($bill_id) ?></title>
    <link rel="stylesheet" href="style.css" />
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .receipt { width: 700px; max-width: 100%; margin: 0 auto; background:#fff; padding: 24px; border-radius:8px; box-shadow: 0 2px 12px rgba(0,0,0,0.06); }
        .receipt-header { display:flex; justify-content:space-between; align-items:center; margin-bottom: 16px; }
        .receipt-title { font-size: 1.5em; font-weight: bold; }
        .receipt-details { margin-top: 12px; font-size: 1.05em; }
        .line { display:flex; justify-content: space-between; padding: 8px 0; border-top: 1px dashed #ddd; }
        .actions { margin: 12px 0 24px 0; display:flex; gap:10px; }
        .btn { padding: 8px 12px; border-radius:4px; border: none; cursor:pointer; }
        .btn-primary { background:#007bff; color:white; }
        .btn-secondary { background:#6c757d; color:white; }
        @media print { .actions { display: none; } }
    </style>
</head>
<body>
    <?php if (!empty($_SESSION['error'])): ?>
        <div class="error-message"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    <div class="receipt" id="receipt">
        <div class="receipt-header">
            <div style="display:flex; align-items:center; gap:12px;">
                <?php if (file_exists(__DIR__ . '/assets/hospital_header.jpg')): ?>
                    <img src="assets/hospital_header.jpg" alt="Hospital" style="height:54px; object-fit:contain; border-radius:4px;" />
                <?php endif; ?>
                <div class="receipt-title">Billing Receipt</div>
            </div>
            <div>#<?= htmlspecialchars($bill_id) ?></div>
        </div>
        <?php if (!empty($patient_history)): ?>
            <div style="margin-top:12px; font-size:1em;">
                <h3 style="margin-bottom:8px;">Patient Health History</h3>
                <div><?= nl2br(htmlspecialchars($patient_history)) ?></div>
            </div>
        <?php endif; ?>
        <div class="receipt-details">
            <?php if (!empty($appointment_id)): ?>
                <div><strong>Appointment:</strong> <a href="view_appointments.php?appointment_id=<?= htmlspecialchars($appointment_id) ?>" target="_blank">#<?= htmlspecialchars($appointment_id) ?></a></div>
            <?php endif; ?>
            <div><strong>Patient:</strong> <?= htmlspecialchars($patient_name) ?></div>
            <?php if (!empty($recent_doctor_name)): ?>
                <div><strong>Recent Doctor:</strong> <?= htmlspecialchars($recent_doctor_name) ?></div>
            <?php else: ?>
                <div><strong>Recent Doctor:</strong> N/A</div>
            <?php endif; ?>
            <?php if (!empty($recent_visit_date)): ?>
                <div><strong>Last Visit:</strong> <?= htmlspecialchars(date('Y-m-d H:i', strtotime($recent_visit_date))) ?></div>
            <?php endif; ?>
            <?php if (!empty($patient_address)): ?>
                <div><strong>Address:</strong> <?= nl2br(htmlspecialchars($patient_address)) ?></div>
            <?php endif; ?>
            <div><strong>Date:</strong> <?= htmlspecialchars($display_date) ?></div>
            <div class="line"><div><strong>Amount</strong></div><div><strong><?= htmlspecialchars($display_amount) ?></strong></div></div>
            <div class="line"><div><strong>Status</strong></div><div><?= htmlspecialchars($status) ?></div></div>
            <?php if (!empty($recent_diagnosis) || !empty($recent_treatment) || !empty($recent_notes)): ?>
                <div style="margin-top:12px;"><strong>Recent Clinical Notes</strong></div>
                <?php if (!empty($recent_diagnosis)): ?>
                    <div><strong>Diagnosis:</strong> <?= nl2br(htmlspecialchars($recent_diagnosis)) ?></div>
                <?php endif; ?>
                <?php if (!empty($recent_treatment)): ?>
                    <div><strong>Treatment:</strong> <?= nl2br(htmlspecialchars($recent_treatment)) ?></div>
                <?php endif; ?>
                <?php if (!empty($recent_notes)): ?>
                    <div><strong>Notes:</strong> <?= nl2br(htmlspecialchars($recent_notes)) ?></div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="actions">
            <button class="btn btn-primary" onclick="window.print();">Print Receipt</button>
            <button class="btn btn-secondary" id="downloadPdf">Download PDF</button>
            <a class="btn" href="view_patients.php">Back</a>
        </div>
    </div>
    <script>
        document.getElementById('downloadPdf').addEventListener('click', function () {
            // Redirect to server-side PDF generation
            window.location.href = 'billing_receipt_pdf.php?bill_id=<?= htmlspecialchars($bill_id) ?>';
        });
    </script>
</body>
</html>
