<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

include 'db_connect.php';

ob_start();
?>

<?php
// Fetch recent medical records for dashboard display
$medical_records_result = $conn->query("SELECT mr.record_id, p.name AS patient_name, d.name AS doctor_name, mr.visit_date, mr.diagnosis FROM medical_records mr JOIN patients p ON mr.patient_id = p.patient_id JOIN doctors d ON mr.doctor_id = d.doctor_id ORDER BY mr.visit_date DESC LIMIT 5");
$medical_records = [];
if ($medical_records_result) {
    while ($row = $medical_records_result->fetch_assoc()) {
        $medical_records[] = $row;
    }
}
?>

<section class="dashboard container" data-aos="fade-up">
    <h2 class="section-title">Hospital Dashboard</h2>
    <div class="dashboard-grid">
        <div class="tool-card" data-aos="fade-up" data-aos-delay="100" tabindex="0" aria-haspopup="true" aria-expanded="false" aria-controls="patient-menu" role="button" onclick="toggleMenu('patient-menu')" onkeydown="if(event.key==='Enter'){toggleMenu('patient-menu')}">
            <h3 class="tool-title">Patient</h3>
            <ul class="popup-menu" id="patient-menu" role="menu" aria-label="Patient options">
                <li role="menuitem"><a href="add_patient.php">Add Patient</a></li>
                <li role="menuitem"><a href="view_patients.php">View Patients</a></li>
            </ul>
        </div>
        <div class="tool-card" data-aos="fade-up" data-aos-delay="200" tabindex="0" aria-haspopup="true" aria-expanded="false" aria-controls="doctor-menu" role="button" onclick="toggleMenu('doctor-menu')" onkeydown="if(event.key==='Enter'){toggleMenu('doctor-menu')}">
            <h3 class="tool-title">Doctor</h3>
            <ul class="popup-menu" id="doctor-menu" role="menu" aria-label="Doctor options">
                <li role="menuitem"><a href="add_doctor.php">Add Doctor</a></li>
                <li role="menuitem"><a href="view_doctors.php">View Doctors</a></li>
            </ul>
        </div>
        <div class="tool-card" data-aos="fade-up" data-aos-delay="300" tabindex="0" aria-haspopup="true" aria-expanded="false" aria-controls="appointment-menu" role="button" onclick="toggleMenu('appointment-menu')" onkeydown="if(event.key==='Enter'){toggleMenu('appointment-menu')}">
            <h3 class="tool-title">Appointment</h3>
            <ul class="popup-menu" id="appointment-menu" role="menu" aria-label="Appointment options">
                <li role="menuitem"><a href="add_appointment.php">Add Appointment</a></li>
                <li role="menuitem"><a href="view_appointments.php">View Appointments</a></li>
            </ul>
        </div>
        <div class="tool-card" data-aos="fade-up" data-aos-delay="400" tabindex="0" aria-haspopup="true" aria-expanded="false" aria-controls="billing-menu" role="button" onclick="toggleMenu('billing-menu')" onkeydown="if(event.key==='Enter'){toggleMenu('billing-menu')}">
            <h3 class="tool-title">Billing</h3>
            <ul class="popup-menu" id="billing-menu" role="menu" aria-label="Billing options">
                <li role="menuitem"><a href="add_billing.php">Add Billing</a></li>
            </ul>
        </div>
        <div class="tool-card" data-aos="fade-up" data-aos-delay="500" tabindex="0" aria-haspopup="true" aria-expanded="false" aria-controls="reports-menu" role="button" onclick="toggleMenu('reports-menu')" onkeydown="if(event.key==='Enter'){toggleMenu('reports-menu')}">
            <h3 class="tool-title">Reports</h3>
            <ul class="popup-menu" id="reports-menu" role="menu" aria-label="Reports options">
                <li role="menuitem"><a href="reports.php">View Reports</a></li>
                <li role="menuitem"><a href="add_reports.php">Generate Report</a></li>
            </ul>
        </div>
        <div class="tool-card" data-aos="fade-up" data-aos-delay="600" tabindex="0" aria-haspopup="true" aria-expanded="false" aria-controls="departments-menu" role="button" onclick="toggleMenu('departments-menu')" onkeydown="if(event.key==='Enter'){toggleMenu('departments-menu')}">
            <h3 class="tool-title">Departments</h3>
            <ul class="popup-menu" id="departments-menu" role="menu" aria-label="Departments options">
                <li role="menuitem"><a href="add_departments.php">Add Department</a></li>
                <li role="menuitem"><a href="view_departments.php">View Departments</a></li>
            </ul>
        </div>
        <div class="tool-card" data-aos="fade-up" data-aos-delay="700" tabindex="0" aria-haspopup="true" aria-expanded="false" aria-controls="inventory-menu" role="button" onclick="toggleMenu('inventory-menu')" onkeydown="if(event.key==='Enter'){toggleMenu('inventory-menu')}">
            <h3 class="tool-title">Inventory</h3>
            <ul class="popup-menu" id="inventory-menu" role="menu" aria-label="Inventory options">
                <li role="menuitem"><a href="add_inventory.php">Add Inventory</a></li>
                <li role="menuitem"><a href="view_inventory.php">View Inventory</a></li>
            </ul>
        </div>
        <div class="tool-card" data-aos="fade-up" data-aos-delay="800" tabindex="0" aria-haspopup="true" aria-expanded="false" aria-controls="medical-records-menu" role="button" onclick="toggleMenu('medical-records-menu')" onkeydown="if(event.key==='Enter'){toggleMenu('medical-records-menu')}">
            <h3 class="tool-title">Medical Records</h3>
            <ul class="popup-menu" id="medical-records-menu" role="menu" aria-label="Medical Records options">
                <li role="menuitem"><a href="add_medical_record.php">Add Record</a></li>
                <li role="menuitem"><a href="view_medical_records.php">View Records</a></li>
            </ul>
        </div>
        <div class="tool-card" data-aos="fade-up" data-aos-delay="900" tabindex="0" aria-haspopup="true" aria-expanded="false" aria-controls="roles-menu" role="button" onclick="toggleMenu('roles-menu')" onkeydown="if(event.key==='Enter'){toggleMenu('roles-menu')}">
            <h3 class="tool-title">Roles</h3>
            <ul class="popup-menu" id="roles-menu" role="menu" aria-label="Roles options">
                <li role="menuitem"><a href="add_roles.php">Add Role</a></li>
                <li role="menuitem"><a href="view_roles.php">View Roles</a></li>
            </ul>
        </div>
        <div class="tool-card" data-aos="fade-up" data-aos-delay="1000" tabindex="0" aria-haspopup="true" aria-expanded="false" aria-controls="user-roles-menu" role="button" onclick="toggleMenu('user-roles-menu')" onkeydown="if(event.key==='Enter'){toggleMenu('user-roles-menu')}">
            <h3 class="tool-title">User Roles</h3>
            <ul class="popup-menu" id="user-roles-menu" role="menu" aria-label="User Roles options">
                <li role="menuitem"><a href="add_user_roles.php">Assign Role</a></li>
                <li role="menuitem"><a href="view_user_roles.php">View User Roles</a></li>
            </ul>
        </div>
        <div class="tool-card" data-aos="fade-up" data-aos-delay="1050" tabindex="0" aria-haspopup="true" aria-expanded="false" aria-controls="users-menu" role="button" onclick="toggleMenu('users-menu')" onkeydown="if(event.key==='Enter'){toggleMenu('users-menu')}">
            <h3 class="tool-title">Users</h3>
            <ul class="popup-menu" id="users-menu" role="menu" aria-label="Users options">
                <li role="menuitem"><a href="add_users.php">Add Users</a></li>
                <li role="menuitem"><a href="view_users.php">View Users</a></li>
            </ul>
        </div>
        <div class="tool-card" data-aos="fade-up" data-aos-delay="1100" tabindex="0" aria-haspopup="true" aria-expanded="false" aria-controls="logs-menu" role="button" onclick="toggleMenu('logs-menu')" onkeydown="if(event.key==='Enter'){toggleMenu('logs-menu')}">
            <h3 class="tool-title">Logs</h3>
            <ul class="popup-menu" id="logs-menu" role="menu" aria-label="Logs options">
                <li role="menuitem"><a href="view_logs.php">View Logs</a></li>
            </ul>
        </div>
    </div>
    </div>

    <div class="medical-records-card" data-aos="fade-up" data-aos-delay="1300" style="background: rgba(255, 255, 255, 0.9); padding: 20px; border-radius: 8px;">
        <h3 class="section-subtitle">Recent Medical Records</h3>
        <?php if (count($medical_records) === 0): ?>
            <p>No medical records found.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Visit Date</th>
                        <th>Diagnosis</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($medical_records as $record): ?>
                    <tr>
                        <td><?= htmlspecialchars($record['patient_name']) ?></td>
                        <td><?= htmlspecialchars($record['doctor_name']) ?></td>
                        <td><?= htmlspecialchars($record['visit_date']) ?></td>
                        <td><?= nl2br(htmlspecialchars($record['diagnosis'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <a href="add_medical_record.php" class="btn-primary">Add New Medical Record</a>
        <?php endif; ?>
    </div>
</section>

<?php
$page_title = "Dashboard";
$page_content = ob_get_clean();
include __DIR__ . '/templates/layout.php';
?>

<script>
  function toggleMenu(menuId) {
    const menu = document.getElementById(menuId);
    if (!menu) return;
    const isExpanded = menu.style.display === 'block';
    // Close all popup menus
    document.querySelectorAll('.popup-menu').forEach(m => m.style.display = 'none');
    if (!isExpanded) {
      menu.style.display = 'block';
    }
  }

  // Close popup menus when clicking outside
  document.addEventListener('click', function(event) {
    if (!event.target.closest('.tool-card')) {
      document.querySelectorAll('.popup-menu').forEach(m => m.style.display = 'none');
    }
  });
</script>
