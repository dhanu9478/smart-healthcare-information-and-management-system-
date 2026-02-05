<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'csrf_token.php';
include 'db_connect.php';

$message = '';

// Handle form submission to generate a report
include 'utils.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_post_request();

    $report_name = sanitize_input($_POST['report_name']);
    $report_type = sanitize_input($_POST['report_type']);

    if (!$report_name || !$report_type) {
        $message = "❌ Please fill in all required fields.";
    } else {
        // Generate report data based on report_type
        $report_data = '';
        if ($report_type === 'patients') {
            $result = $conn->query("SELECT * FROM patients");
            $rows = [];
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            $report_data = json_encode($rows);
        } elseif ($report_type === 'doctors') {
            $result = $conn->query("SELECT * FROM doctors");
            $rows = [];
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            $report_data = json_encode($rows);
        } elseif ($report_type === 'appointments') {
            $result = $conn->query("SELECT * FROM appointments");
            $rows = [];
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            $report_data = json_encode($rows);
        } else {
            $message = "❌ Unknown report type.";
        }

        if (!$message) {
            $stmt = $conn->prepare("INSERT INTO reports (report_name, generated_on, report_data) VALUES (?, NOW(), ?)");
            if (!$stmt) {
                die("Prepare failed: " . $conn->error);
            }
            $stmt->bind_param("ss", $report_name, $report_data);
            if ($stmt->execute()) {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $message = "✅ Report generated and saved successfully!";
            } else {
                $message = "❌ Error: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Fetch existing reports
$reports_result = $conn->query("SELECT report_id, report_name, generated_on FROM reports ORDER BY generated_on DESC");
$reports = [];
if ($reports_result) {
    while ($row = $reports_result->fetch_assoc()) {
        $reports[] = $row;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reports</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <style>
        /* Styling and animations similar to previous pages */
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f0f4f8;
            animation: fadeIn 1s ease-in;
        }
        h1 {
            color: #333;
        }
        form {
            background: white;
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
            background: white;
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
    <h1>Reports</h1>
    <form action="add_reports.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>" />
        <label for="report_name">Report Name</label>
        <input type="text" name="report_name" id="report_name" required />
        <label for="report_type">Report Type</label>
        <select name="report_type" id="report_type" required>
            <option value="" disabled selected>Select Report Type</option>
            <option value="patients">Patients</option>
            <option value="doctors">Doctors</option>
            <option value="appointments">Appointments</option>
        </select>
        <button type="submit">Generate Report</button>
    </form>

    <h2>Existing Reports</h2>
    <table>
        <thead>
            <tr>
                <th>Report Name</th>
                <th>Generated On</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reports as $report): ?>
            <tr>
                <td><?= htmlspecialchars($report['report_name']) ?></td>
                <td><?= htmlspecialchars($report['generated_on']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
