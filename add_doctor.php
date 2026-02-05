<?php
include 'auth.php';
check_role(['admin']);

include 'utils.php';
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_post_request();

    // Sanitize and validate inputs
    $name = sanitize_input($_POST['name']);
    $specialty = sanitize_input($_POST['specialty']);
    $phone = sanitize_input($_POST['phone']);
    $email = sanitize_email($_POST['email']);
    $department_id = sanitize_int($_POST['department_id']);

    if (!$name || !$specialty || !$department_id || ($email === false && !empty($_POST['email']))) {
        $message = "❌ Invalid input data. Please check your entries.";
    } else {
        // Server-side validation: enforce 10 digits when phone is provided
        $digitsOnly = preg_replace('/\D/', '', $phone);
        if (!empty($digitsOnly) && strlen($digitsOnly) !== 10) {
            $message = "❌ Phone number must be exactly 10 digits.";
        }
        $phone = $digitsOnly;
        if (empty($message)) {
            $stmt = $conn->prepare("INSERT INTO doctors (name, specialty, phone, email, department_id) VALUES (?, ?, ?, ?, ?)");
            if (!$stmt) {
                die("Prepare failed: " . $conn->error);
            }
            $stmt->bind_param("ssssi", $name, $specialty, $phone, $email, $department_id);

            if ($stmt->execute()) {
                // Regenerate CSRF token after successful insertion
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $message = "✅ Doctor added successfully!";

                // Log doctor addition
                $user_id = $_SESSION['user_id'] ?? null;
                if ($user_id) {
                    $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, details) VALUES (?, ?, ?)");
                    $action = "Added new doctor";
                    $details = "Doctor name: " . $name;
                    $log_stmt->bind_param("iss", $user_id, $action, $details);
                    $log_stmt->execute();
                    $log_stmt->close();
                }
            } else {
                $message = "❌ Error: " . $stmt->error;
            }
            $stmt->close();
        }
        
    }
}

// Fetch departments for dropdown
$departments_result = $conn->query("SELECT department_id, name FROM departments");
if (!$departments_result) {
    die("Error fetching departments: " . $conn->error);
}
$departments = [];
if ($departments_result) {
    while ($row = $departments_result->fetch_assoc()) {
        $departments[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Add Doctor - Hospital Management System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@400;600&display=swap" rel="stylesheet" />
</head>
<body>
    <header class="header">
        <div class="container header-container">
            <div class="logo">
                <img src="assets/hospital_header.jpg" alt="Hospital Logo" />
                <span>Hospital Management System</span>
            </div>
            <nav class="nav">
                <ul>
                    <li><a href="index.php">Dashboard</a></li>
                    <li><a href="view_patients.php">Patients</a></li>
                    <li><a href="view_doctors.php" class="active">Doctors</a></li>
                    <li><a href="view_appointments.php">Appointments</a></li>
                </ul>
            </nav>
            <div class="menu-toggle" id="menu-toggle">&#9776;</div>
        </div>
    </header>

    <main class="container">
        <?php if (!empty($message)): ?>
            <div class="<?php echo strpos($message, '❌') === 0 ? 'error-message' : 'success-message'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        <h1 style="font-size: 2.5em; margin-bottom: 20px;">Add New Doctor</h1>
        <form action="add_doctor.php" method="POST" class="form-card" style="display: flex; flex-direction: column; gap: 20px; font-size: 1.5em;">
            <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>" />
            <input type="text" name="name" placeholder="Doctor Name" required style="font-size: 1.2em; padding: 6px;" />
            <input type="text" name="specialty" placeholder="Specialty" required style="font-size: 1.2em; padding: 6px;" />
            <input type="text" name="phone" id="phone" placeholder="Phone Number" pattern="\d{10}" maxlength="10" inputmode="numeric" style="font-size: 1.2em; padding: 6px;" />
            <input type="email" name="email" placeholder="Email" style="font-size: 1.2em; padding: 6px;" />
            <label for="department_id" style="font-size: 1.1em; margin-bottom: 10px; font-weight: bold;">Department</label>
            <select name="department_id" id="department_id" required style="font-size: 1.2em; padding: 6px;">
                <option value="" disabled selected>Select Department</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?= htmlspecialchars($dept['department_id']) ?>"><?= htmlspecialchars($dept['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-primary" style="font-size: 1.5em; padding: 12px;">Add Doctor</button>
        </form>
        <a href="view_doctors.php" class="btn-link" style="display: block; font-size: 1.5em; margin-top: 20px;">View Doctors</a>
    </main>

    <footer class="footer">
        <div class="container footer-container">
            <p>&copy; <?= date('Y') ?> Hospital Management System. All rights reserved.</p>
        </div>
    </footer>

    <script>
        const menuToggle = document.getElementById('menu-toggle');
        const nav = document.querySelector('.nav');

        menuToggle.addEventListener('click', () => {
            nav.classList.toggle('active');
        });
    </script>
    <script>
        (function() {
            const phoneInput = document.getElementById('phone');
            if (!phoneInput) return;
            phoneInput.addEventListener('input', (e) => {
                const digits = e.target.value.replace(/\D/g, '');
                e.target.value = digits.slice(0, 10);
            });
            const form = document.querySelector('form');
            form.addEventListener('submit', function (e) {
                const phoneVal = phoneInput.value.replace(/\D/g, '');
                if (phoneVal && phoneVal.length !== 10) {
                    e.preventDefault();
                    alert('Phone number must be exactly 10 digits.');
                }
            });
        })();
    </script>
</body>
</html>
