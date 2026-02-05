<?php
include 'utils.php';
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_post_request();

    $name = sanitize_input($_POST['name']);
    $gender = sanitize_input($_POST['gender']);
    $address = sanitize_input($_POST['address']);
    $date_of_birth = sanitize_input($_POST['date_of_birth']);
    $age = sanitize_int($_POST['age']);
    $phone = sanitize_input($_POST['phone']);
    $medical_history = sanitize_input($_POST['medical_history']);

    if (!$name || !$gender || !$address || !$date_of_birth || !$age || !$phone) {
        $message = "❌ Invalid input data. Please check your entries.";
    } else {
        // Server-side validation for phone number (exactly 10 digits)
        $digitsOnly = preg_replace('/\D/', '', $phone);
        if (strlen($digitsOnly) !== 10) {
            $message = "❌ Phone number must be exactly 10 digits.";
        }
        $phone = $digitsOnly;
        // Ensure the 'photo' column exists before inserting
        $col_check = $conn->query("SHOW COLUMNS FROM patients LIKE 'photo'");
        if ($col_check && $col_check->num_rows === 0) {
            $conn->query("ALTER TABLE patients ADD COLUMN photo VARCHAR(255) DEFAULT NULL");
        }

        // Handle file upload (optional)
        $photo_db_path = null;
        if (!empty($_FILES['photo']) && isset($_FILES['photo']['tmp_name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg','image/png','image/gif'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $_FILES['photo']['tmp_name']);
            finfo_close($finfo);
            if (in_array($mime, $allowed_types)) {
                $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $target_dir = __DIR__ . '/uploads/patients/';
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0755, true);
                }
                $filename = uniqid('patient_', true) . '.' . $ext;
                $dest_path = $target_dir . $filename;
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest_path)) {
                    $photo_db_path = 'uploads/patients/' . $filename;
                }
            }
        }

        if (empty($message)) {
            if ($photo_db_path !== null) {
                $stmt = $conn->prepare("INSERT INTO patients (name, gender, address, dob, age, phone, medical_history, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            } else {
                $stmt = $conn->prepare("INSERT INTO patients (name, gender, address, dob, age, phone, medical_history) VALUES (?, ?, ?, ?, ?, ?, ?)");
            }
            if (!$stmt) {
                die("Prepare failed: " . $conn->error);
            }
            if ($photo_db_path !== null) {
                $stmt->bind_param("ssssisss", $name, $gender, $address, $date_of_birth, $age, $phone, $medical_history, $photo_db_path);
            } else {
                $stmt->bind_param("ssssiss", $name, $gender, $address, $date_of_birth, $age, $phone, $medical_history);
            }

            if ($stmt->execute()) {
            generate_csrf_token();
            $message = "✅ Patient registered successfully!";

            // Log patient addition
            $user_id = $_SESSION['user_id'] ?? null;
            if ($user_id) {
                $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, details) VALUES (?, ?, ?)");
                $action = "Added new patient";
                $details = "Patient name: " . $name;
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Add Patient - Hospital Management System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@400;600&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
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
                    <li><a href="view_patients.php" class="active">Patients</a></li>
                    <li><a href="view_doctors.php">Doctors</a></li>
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
        <h1 style="font-size: 2.5em; margin-bottom: 20px;">Register New Patient</h1>
        <form action="add_patient.php" method="POST" enctype="multipart/form-data" class="form-card" style="display: flex; flex-direction: column; gap: 20px; font-size: 1.5em;">
            <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>" />
            <input type="text" name="name" placeholder="Patient Name" required style="font-size: 1.2em; padding: 6px;" />
            <input type="date" name="date_of_birth" id="date_of_birth" placeholder="Date of Birth" required style="font-size: 1.2em; padding: 6px;" oninput="calculateAge()" />
            <input type="number" name="age" id="age" placeholder="Age" required readonly style="font-size: 1.2em; padding: 6px;" />
            <label for="gender" style="font-size: 1.1em; margin-bottom: 10px; font-weight: bold;">Gender</label>
            <select name="gender" id="gender" required style="font-size: 1.2em; padding: 6px;">
                <option value="" disabled selected>Select Gender</option>
                <option value="M">Male</option>
                <option value="F">Female</option>
                <option value="O">Other</option>
            </select>
            <input type="text" name="address" placeholder="Address" required style="font-size: 1.2em; padding: 6px;" />
            <input type="text" name="phone" id="phone" placeholder="Phone Number" required pattern="\d{10}" maxlength="10" inputmode="numeric" style="font-size: 1.2em; padding: 6px;" />
            <textarea name="medical_history" placeholder="Medical History / Disease" rows="4" style="font-size: 1.2em; padding: 6px;"></textarea>
            <label for="photo" style="font-size: 1.1em; margin-bottom: 10px; font-weight: bold;">Upload Photo (optional)</label>
            <input type="file" name="photo" id="photo" accept="image/*" style="font-size: 1.2em; padding: 6px;" />
                <button type="submit" class="btn-primary" style="font-size: 1.5em; padding: 12px;">Register Patient</button>
        </form>
        <a href="view_patients.php" class="btn-link" style="display: block; font-size: 1.5em; margin-top: 20px;">View Registered Patients</a>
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

        function calculateAge() {
            const dobInput = document.getElementById('date_of_birth');
            const ageInput = document.getElementById('age');
            if (!dobInput.value) return;
            const dob = new Date(dobInput.value);
            const today = new Date();
            let age = today.getFullYear() - dob.getFullYear();
            const monthDiff = today.getMonth() - dob.getMonth();
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
                age--;
            }
            ageInput.value = age > 0 ? age : 0;
        }

        // Validate phone input length is 10 digits on client-side before submission
        (function() {
            const phoneInput = document.getElementById('phone');
            if (!phoneInput) return;
            phoneInput.addEventListener('input', (e) => {
                // Keep only digits
                const digits = e.target.value.replace(/\D/g, '');
                e.target.value = digits.slice(0, 10);
            });
            const form = document.querySelector('form');
            form.addEventListener('submit', function (e) {
                const phoneVal = phoneInput.value.replace(/\D/g, '');
                if (phoneVal.length !== 10) {
                    e.preventDefault();
                    alert('Phone number must be exactly 10 digits.');
                }
            });
        })();
    </script>
</body>
</html>
