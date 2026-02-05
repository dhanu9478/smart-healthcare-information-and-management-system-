<?php
include 'auth.php';
check_role(['admin']);

include 'utils.php';
include 'db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_GET['doctor_id'])) {
    header('Location: view_doctors.php');
    exit;
}

$doctor_id = intval($_GET['doctor_id']);
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_post_request();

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
            $stmt = $conn->prepare("UPDATE doctors SET name=?, specialty=?, phone=?, email=?, department_id=? WHERE doctor_id=?");
            if (!$stmt) {
                die("Prepare failed: " . $conn->error);
            }
            $stmt->bind_param("ssssii", $name, $specialty, $phone, $email, $department_id, $doctor_id);

            if ($stmt->execute()) {
                generate_csrf_token();
                $_SESSION['message'] = "✅ Doctor updated successfully!";
                header('Location: view_doctors.php');
                exit;
            } else {
                $message = "❌ Error: " . $stmt->error;
            }
            $stmt->close();
        }
    }
} else {
    $stmt = $conn->prepare("SELECT name, specialty, phone, email, department_id FROM doctors WHERE doctor_id=?");
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $stmt->bind_result($name, $specialty, $phone, $email, $department_id);
    if (!$stmt->fetch()) {
        $stmt->close();
        header('Location: view_doctors.php');
        exit;
    }
    $stmt->close();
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
    <title>Edit Doctor - Hospital Management System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
</head>
<body>
    <h1>Edit Doctor</h1>
    <?php if (!empty($message)): ?>
        <div class="<?php echo strpos($message, '❌') === 0 ? 'error-message' : 'success-message'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    <form action="edit_doctor.php?doctor_id=<?= $doctor_id ?>" method="POST" class="form-card" style="display: flex; flex-direction: column; gap: 20px; font-size: 1.5em;">
        <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>" />
        <input type="text" name="name" placeholder="Doctor Name" required value="<?= htmlspecialchars($name) ?>" style="font-size: 1.2em; padding: 6px;" />
        <input type="text" name="specialty" placeholder="Specialty" required value="<?= htmlspecialchars($specialty) ?>" style="font-size: 1.2em; padding: 6px;" />
        <input type="text" name="phone" id="doctor_phone" placeholder="Phone Number" value="<?= htmlspecialchars($phone ?? '') ?>" pattern="\d{10}" maxlength="10" inputmode="numeric" style="font-size: 1.2em; padding: 6px;" />
        <input type="email" name="email" placeholder="Email" value="<?= htmlspecialchars($email ?? '') ?>" style="font-size: 1.2em; padding: 6px;" />
        <label for="department_id" style="font-size: 1.1em; margin-bottom: 10px; font-weight: bold;">Department</label>
        <select name="department_id" id="department_id" required style="font-size: 1.2em; padding: 6px;">
            <option value="" disabled>Select Department</option>
            <?php foreach ($departments as $dept): ?>
                <option value="<?= htmlspecialchars($dept['department_id']) ?>" <?= $department_id == $dept['department_id'] ? 'selected' : '' ?>><?= htmlspecialchars($dept['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-primary" style="font-size: 1.5em; padding: 12px;">Update Doctor</button>
    </form>
    <a href="view_doctors.php" class="btn-link" style="display: block; font-size: 1.5em; margin-top: 20px;">Back to Doctors</a>
    <script>
        (function() {
            const phoneInput = document.getElementById('doctor_phone');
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
