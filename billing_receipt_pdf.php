<?php
// Generate server-side PDF if dompdf is installed
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';
include 'utils.php';

$bill_id = intval($_GET['bill_id'] ?? 0);
if ($bill_id <= 0) {
    die('Invalid bill id');
}

$stmt = $conn->prepare("SELECT b.bill_id, b.amount, b.billing_date, b.status, p.patient_id, p.name AS patient_name, p.address AS patient_address, p.medical_history AS patient_history FROM billing b JOIN patients p ON b.patient_id = p.patient_id WHERE b.bill_id = ?");
if (!$stmt) {
    die('Prepare failed: ' . $conn->error);
}
$stmt->bind_param('i', $bill_id);
$stmt->execute();
$patient_history = null;
$stmt->bind_result($bill_id, $amount, $billing_date, $status, $patient_id, $patient_name, $patient_address, $patient_history);
if (!$stmt->fetch()) {
    $stmt->close();
    die('Billing record not found');
}
$stmt->close();

// Fetch doctor and recent visit similarly to billing_receipt.php
$recent_visit_date = null; $recent_diagnosis = null; $recent_treatment = null; $recent_notes = null; $recent_doctor_name = null;
$mr_stmt = $conn->prepare("SELECT mr.visit_date, mr.diagnosis, mr.treatment, mr.notes, d.name AS doctor_name FROM medical_records mr JOIN doctors d ON mr.doctor_id = d.doctor_id WHERE mr.patient_id = ? ORDER BY mr.visit_date DESC LIMIT 1");
if ($mr_stmt) {
    $mr_stmt->bind_param('i', $patient_id);
    $mr_stmt->execute();
    $mr_stmt->bind_result($recent_visit_date, $recent_diagnosis, $recent_treatment, $recent_notes, $recent_doctor_name);
    $mr_stmt->fetch();
    $mr_stmt->close();
}
$ap_stmt = $conn->prepare("SELECT a.appointment_date, d.name AS doctor_name FROM appointments a JOIN doctors d ON a.doctor_id = d.doctor_id WHERE a.patient_id = ? ORDER BY a.appointment_date DESC LIMIT 1");
if ($ap_stmt) {
    $ap_stmt->bind_param('i', $patient_id);
    $ap_stmt->execute();
    $ap_stmt->bind_result($appt_date, $appt_doctor_name);
    $ap_stmt->fetch();
    $ap_stmt->close();
}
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

$display_date = date('Y-m-d H:i', strtotime($billing_date));
$display_amount = number_format((float)$amount, 2);

// Build HTML content for the PDF
$html = '<!DOCTYPE html><html><head><meta charset="utf-8" /><style>body{font-family:Arial, sans-serif;} .receipt{width:700px;margin:0 auto;padding:20px;border:1px solid #ddd;} .line{display:flex;justify-content:space-between;padding:8px 0;border-top:1px dashed #eee;} </style></head><body>';
$html .= '<div class="receipt">';
$html .= '<h2>Billing Receipt #' . htmlspecialchars($bill_id) . '</h2>';
$html .= '<p><strong>Patient:</strong> ' . htmlspecialchars($patient_name) . '</p>';
if (!empty($recent_doctor_name)) { $html .= '<p><strong>Recent Doctor:</strong> ' . htmlspecialchars($recent_doctor_name) . '</p>'; }
$html .= '<p><strong>Date:</strong> ' . htmlspecialchars($display_date) . '</p>';
$html .= '<div class="line"><div><strong>Amount</strong></div><div><strong>' . htmlspecialchars($display_amount) . '</strong></div></div>';
$html .= '<div class="line"><div><strong>Status</strong></div><div>' . htmlspecialchars($status) . '</div></div>';
if (!empty($recent_diagnosis)) { $html .= '<p><strong>Diagnosis:</strong> ' . nl2br(htmlspecialchars($recent_diagnosis)) . '</p>'; }
if (!empty($patient_history)) { $html .= '<h3>Patient Health History</h3><p>' . nl2br(htmlspecialchars($patient_history)) . '</p>'; }
$html .= '</div></body></html>';

// Load autoload and generate PDF with dompdf
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    $_SESSION['error'] = 'Server-side PDF is not available on this installation. Please use Print / Download PDF in the receipt page.';
    header('Location: billing_receipt.php?bill_id=' . $bill_id);
    exit;
}

if (class_exists('Dompdf\\Dompdf')) {
    try {
        $dompdf = new Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();
        $dompdf->stream('receipt_' . $bill_id . '.pdf', array("Attachment" => 1));
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = 'Error generating PDF: ' . htmlspecialchars($e->getMessage());
        header('Location: billing_receipt.php?bill_id=' . $bill_id);
        exit;
    }
} else {
    $_SESSION['error'] = 'Server-side PDF is not available on this installation. Please use Print / Download PDF in the receipt page.';
    header('Location: billing_receipt.php?bill_id=' . $bill_id);
    exit;
}
