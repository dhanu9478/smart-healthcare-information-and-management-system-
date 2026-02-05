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

    $staff_id = sanitize_int($_POST['staff_id']);
    $role = sanitize_input($_POST['role']);
    $shift_start = sanitize_input($_POST['shift_start']);
    $shift_end = sanitize_input($_POST['shift_end']);

    if (!$staff_id || !$role || !$shift_start || !$shift_end) {
        $message = "❌ Please fill in all required fields.";
    } else {
        $stmt = $conn->prepare("INSERT INTO staff_schedule (staff_id, role, shift_start, shift_end) VALUES (?, ?, ?, ?)");
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("isss", $staff_id, $role, $shift_start, $shift_end);
        if ($stmt->execute()) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $message = "✅ Staff schedule added successfully!";
        } else {
            $message = "❌ Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Fetch staff for dropdown (assuming doctors and patients are staff, or you can create a staff table)
$staff_result = $conn->query("SELECT doctor_id AS staff_id, name FROM doctors UNION SELECT patient_id AS staff_id, name FROM patients");
$staff = [];
if ($staff_result) {
    while ($row = $staff_result->fetch_assoc()) {
        $staff[] = $row;
    }
}

$schedules_result = $conn->query("SELECT s.schedule_id, s.staff_id, d.name AS staff_name, s.role, s.shift_start, s.shift_end FROM staff_schedule s LEFT JOIN doctors d ON s.staff_id = d.doctor_id ORDER BY s.shift_start DESC");
$schedules = [];
if ($schedules_result) {
    while ($row = $schedules_result->fetch_assoc()) {
        $schedules[] = $row;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Staff Scheduling</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <style>
        /* Styling and animations similar to previous pages */
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: url('hospital_background.jpg') no-repeat center center fixed;
            background-size: cover;
            animation: fadeIn 1s ease-in;
            color: #333;
        }
        h1 {
            color: #fff;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.7);
        }
        form {
            background: rgba(255, 255, 255, 0.9);
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            animation: slideDown 0.5s ease-out;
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
            font-size: 14px;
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
            background: rgba(255, 255, 255, 0.9);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            animation: fadeIn 1s ease-in;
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
    <?php if (!empty($message)) echo "<p>$message</p>"; ?>
    <h1>Staff Scheduling</h1>
    <form action="add_staff_schedule.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>" />
        <label for="staff_id">Staff</label>
        <select name="staff_id" id="staff_id" required>
            <option value="" disabled selected>Select Staff</option>
            <?php foreach ($staff as $member): ?>
                <option value="<?= htmlspecialchars($member['staff_id']) ?>"><?= htmlspecialchars($member['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="role">Role</label>
        <input type="text" name="role" id="role" placeholder="Role (e.g., Nurse, Technician)" required />
        <label for="shift_start">Shift Start</label>
        <input type="datetime-local" name="shift_start" id="shift_start" required />
        <label for="shift_end">Shift End</label>
        <input type="datetime-local" name="shift_end" id="shift_end" required />
        <button type="submit">Add Schedule</button>
    </form>

    <h2>Existing Staff Schedules</h2>
    <table>
        <thead>
            <tr>
        <th>Staff Name</th>
        <th>Role</th>
        <th>Shift Start</th>
        <th>Shift End</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($schedules as $schedule): ?>
            <tr>
                <td><?= htmlspecialchars($schedule['staff_name'] ?? $schedule['staff_id']) ?></td>
                <td><?= htmlspecialchars($schedule['role']) ?></td>
                <td><?= htmlspecialchars($schedule['shift_start']) ?></td>
                <td><?= htmlspecialchars($schedule['shift_end']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
