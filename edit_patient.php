<?php
include 'utils.php';
include 'db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ensure we have a patient id from GET and set it before calling helpers
if (!isset($_GET['patient_id'])) {
    header('Location: view_patients.php');
    exit;
}
$patient_id = intval($_GET['patient_id']);

// Helper: load patient data into variables (used both for GET and when POST validation fails)
function load_patient_data($conn, $patient_id) {
    $col_check = $conn->query("SHOW COLUMNS FROM patients LIKE 'photo'");
    $include_photo = false;
    if ($col_check && $col_check->num_rows === 1) {
        $include_photo = true;
    }
    if ($include_photo) {
        $stmt = $conn->prepare("SELECT name, gender, address, dob, age, phone, medical_history, photo FROM patients WHERE patient_id=?");
    } else {
        $stmt = $conn->prepare("SELECT name, gender, address, dob, age, phone, medical_history FROM patients WHERE patient_id=?");
    }
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    if ($include_photo) {
        $stmt->bind_result($name, $gender, $address, $date_of_birth, $age, $phone, $medical_history, $photo);
    } else {
        $stmt->bind_result($name, $gender, $address, $date_of_birth, $age, $phone, $medical_history);
        $photo = null;
    }
    if (!$stmt->fetch()) {
        $stmt->close();
        header('Location: view_patients.php');
        exit;
    }
    $stmt->close();
    // return associative compacted array of data for template
    return compact('name','gender','address','date_of_birth','age','phone','medical_history','photo');
}

// Load patient data and merge with any submitted POST values
$data = load_patient_data($conn, $patient_id);
$name = isset($name) && $name !== '' ? $name : ($data['name'] ?? '');
$gender = isset($gender) && $gender !== '' ? $gender : ($data['gender'] ?? '');
$address = isset($address) && $address !== '' ? $address : ($data['address'] ?? '');
$date_of_birth = isset($date_of_birth) && $date_of_birth !== '' ? $date_of_birth : ($data['date_of_birth'] ?? '');
$age = isset($age) && $age !== '' ? $age : ($data['age'] ?? '');
$phone = isset($phone) && $phone !== '' ? $phone : ($data['phone'] ?? '');
$medical_history = isset($medical_history) && $medical_history !== '' ? $medical_history : ($data['medical_history'] ?? '');
$photo = isset($photo) && $photo !== null ? $photo : ($data['photo'] ?? null);

// Normalize and format values for form inputs
if (!empty($date_of_birth)) {
    $date_of_birth = date('Y-m-d', strtotime($date_of_birth));
}
$age = intval($age ?? 0);
$phone = preg_replace('/\D/', '', $phone ?? '');

// Current stored data display (helps users confirm old values)
// No separate 'current stored data' panel — the form fields are prefilled like edit_doctor.php
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_post_request();

    $name = sanitize_input($_POST['name']);
    $gender = sanitize_input($_POST['gender']);
    $address = sanitize_input($_POST['address']);
    $date_of_birth = sanitize_input($_POST['dob']);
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
        } else {
            $phone = $digitsOnly;
        // Ensure 'photo' column exists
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
                $stmt = $conn->prepare("UPDATE patients SET name=?, gender=?, address=?, dob=?, age=?, phone=?, medical_history=?, photo=? WHERE patient_id=?");
            } else {
                $stmt = $conn->prepare("UPDATE patients SET name=?, gender=?, address=?, dob=?, age=?, phone=?, medical_history=? WHERE patient_id=?");
            }
            if (!$stmt) {
                die("Prepare failed: " . $conn->error);
            }
            if ($photo_db_path !== null) {
                $stmt->bind_param("ssssisssi", $name, $gender, $address, $date_of_birth, $age, $phone, $medical_history, $photo_db_path, $patient_id);
            } else {
                $stmt->bind_param("ssssissi", $name, $gender, $address, $date_of_birth, $age, $phone, $medical_history, $patient_id);
            }

            if ($stmt->execute()) {
                generate_csrf_token();
                $_SESSION['message'] = "✅ Patient updated successfully!";
                header('Location: view_patients.php');
                exit;
            } else {
                $message = "❌ Error: " . $stmt->error;
            }
        $stmt->close();
    }
}

}
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Edit Patient - Hospital Management System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
</head>
<body>
    <h1>Edit Patient</h1>
    <p style="color:#666; margin-top: 6px;">You are editing an existing patient record — changes will update the existing entry in the system.</p>
    <!-- Edit patient form: fields are prefilled; summary panel removed to match edit_doctor.php UI -->
    <?php if (!empty($message)): ?>
        <div class="<?php echo strpos($message, '❌') === 0 ? 'error-message' : 'success-message'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    <form action="edit_patient.php?patient_id=<?= $patient_id ?>" method="POST" enctype="multipart/form-data" class="form-card" style="display: flex; flex-direction: column; gap: 20px; font-size: 1.5em;">
        <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>" />
        <input type="text" name="name" placeholder="Patient Name" required value="<?= htmlspecialchars($name ?? '') ?>" style="font-size: 1.2em; padding: 6px;" />
        <input type="date" name="dob" id="date_of_birth" placeholder="Date of Birth" required value="<?= htmlspecialchars($date_of_birth ?? '') ?>" style="font-size: 1.2em; padding: 6px;" oninput="calculateAge()" />
        <input type="number" name="age" id="age" placeholder="Age" required readonly value="<?= htmlspecialchars($age ?? '') ?>" style="font-size: 1.2em; padding: 6px;" />
        <label for="gender" style="font-size: 1.1em; margin-bottom: 10px; font-weight: bold;">Gender</label>
        <select name="gender" id="gender" required style="font-size: 1.2em; padding: 6px;">
            <option value="M" <?= ($gender ?? '') === 'M' || ($gender ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
            <option value="F" <?= ($gender ?? '') === 'F' || ($gender ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
            <option value="O" <?= ($gender ?? '') === 'O' || ($gender ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
        </select>
        <input type="text" name="address" placeholder="Address" required value="<?= htmlspecialchars($address ?? '') ?>" style="font-size: 1.2em; padding: 6px;" />
        <input type="text" name="phone" id="phone" placeholder="Phone Number" required value="<?= htmlspecialchars($phone ?? '') ?>" pattern="\d{10}" maxlength="10" inputmode="numeric" style="font-size: 1.2em; padding: 6px;" />
        <textarea name="medical_history" placeholder="Medical History / Disease" rows="4" style="font-size: 1.2em; padding: 6px;"><?= htmlspecialchars($medical_history ?? '') ?></textarea>
        <label for="photo" style="font-size: 1.1em; margin-bottom: 10px; font-weight: bold;">Patient Photo (optional)</label>
        <?php if (!empty($photo ?? '')): ?>
            <img src="<?= htmlspecialchars($photo) ?>" alt="Patient Photo" style="width:80px; height:80px; object-fit:cover; border-radius:6px; margin-bottom: 10px;" />
        <?php endif; ?>
        <input type="file" name="photo" id="photo" accept="image/*" style="font-size: 1.2em; padding: 6px;" />
        <button type="submit" class="btn-primary" style="font-size: 1.5em; padding: 12px;">Update Patient</button>
    </form>
        <a href="view_patients.php" class="btn-link" style="display: block; font-size: 1.5em; margin-top: 20px;">Back to Patients</a>

    <script>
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
        // Run calculateAge on page load so age shows the existing value
        document.addEventListener('DOMContentLoaded', function() {
            calculateAge();
        });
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
                if (phoneVal.length !== 10) {
                    e.preventDefault();
                    alert('Phone number must be exactly 10 digits.');
                }
            });
        })();
    </script>
</body>
</html>
