<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'auth.php';
check_role(['admin', 'medical_records']);

include 'db_connect.php';

$medical_records_result = $conn->query("SELECT mr.record_id, p.name AS patient_name, d.name AS doctor_name, mr.visit_date, mr.diagnosis FROM medical_records mr JOIN patients p ON mr.patient_id = p.patient_id JOIN doctors d ON mr.doctor_id = d.doctor_id ORDER BY mr.visit_date DESC");
$medical_records = [];
if ($medical_records_result) {
    while ($row = $medical_records_result->fetch_assoc()) {
        $medical_records[] = $row;
    }
} else {
    die("Error fetching medical records: " . $conn->error);
}

ob_start();
?>

<h1>Medical Records</h1>
<style>
    /* Use the same table and layout styles as other views for consistency */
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
    tr:hover { background-color: #f1f1f1; }
    #searchInput { width: 100%; padding: 8px; margin-bottom: 10px; font-size: 1.2em; }
</style>
<input type="text" id="searchInput" oninput="searchMedicalRecords()" placeholder="Search by patient or doctor name or ID..." />
<?php if (count($medical_records) === 0): ?>
    <p>No medical records found.</p>
<?php else: ?>
    <table id="medicalRecordsTable">
        <thead>
            <tr>
                <th>No.</th>
                <th>Patient Name</th>
                <th>Doctor Name</th>
                <th>Visit Date</th>
                <th>Diagnosis</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php $i = 1; foreach ($medical_records as $record): ?>
            <tr data-record-id="<?= htmlspecialchars($record['record_id']) ?>">
                <td><?= htmlspecialchars($i++) ?></td>
                <td><?= htmlspecialchars($record['patient_name']) ?></td>
                <td><?= htmlspecialchars($record['doctor_name']) ?></td>
                <td><?= htmlspecialchars($record['visit_date']) ?></td>
                <td><?= nl2br(htmlspecialchars($record['diagnosis'])) ?></td>
                <td>
                    <a href="edit_medical_record.php?record_id=<?= $record['record_id'] ?>" style="margin-right: 10px; font-weight: bold; color: #007bff;">Update</a>
                    <form action="delete_medical_record.php" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this record?');">
                        <input type="hidden" name="record_id" value="<?= $record['record_id'] ?>" />
                        <button type="submit" style="background-color: #dc3545; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer;">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
    <a href="add_medical_record.php" class="btn-primary" style="display: inline-block; margin-top: 10px;">Add New Medical Record</a>

    <script>
    function searchMedicalRecords() {
        const query = document.getElementById('searchInput').value.toLowerCase();
        const rows = document.querySelectorAll('#medicalRecordsTable tbody tr');
        rows.forEach(row => {
            const patientName = (row.querySelector('td:nth-child(2)') || {textContent: ''}).textContent.toLowerCase();
            const doctorName = (row.querySelector('td:nth-child(3)') || {textContent: ''}).textContent.toLowerCase();
            const id = row.dataset && row.dataset.recordId ? row.dataset.recordId.toLowerCase() : '';
            if (patientName.includes(query) || doctorName.includes(query) || id.includes(query)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
</script>

<?php
$page_title = "Medical Records";
$page_content = ob_get_clean();
include __DIR__ . '/templates/layout.php';
?>
