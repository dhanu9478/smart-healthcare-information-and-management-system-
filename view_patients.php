<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';
include 'utils.php';

$col_check = $conn->query("SHOW COLUMNS FROM patients LIKE 'photo'");
$include_photo = false;
if ($col_check && $col_check->num_rows === 1) {
    $include_photo = true;
}

// Fetch all registered patients (include photo only if present in DB schema)
if ($include_photo) {
    $stmt = $conn->prepare("SELECT patient_id, name, gender, address, dob, age, phone, medical_history, photo FROM patients ORDER BY patient_id ASC");
} else {
    $stmt = $conn->prepare("SELECT patient_id, name, gender, address, dob, age, phone, medical_history FROM patients ORDER BY patient_id ASC");
}
$stmt->execute();
$result = $stmt->get_result();
$patients = [];
while ($row = $result->fetch_assoc()) {
    if (!$include_photo) {
        $row['photo'] = null; // make sure the array key exists to simplify rendering
    }
    $patients[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Patients</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f0f4f8;
            animation: fadeIn 1s ease-in;
            font-size: 20px;
        }
        h1 {
            color: #333;
            font-size: 2.5em;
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
            font-size: 1.2em;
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
        #searchInput {
            width: 100%;
            padding: 8px;
            margin-bottom: 10px;
            font-size: 1.5em;
        }
        button {
            font-size: 1.2em;
            padding: 8px 16px;
        }
    </style>
    <script>
        function searchPatients() {
            const query = document.getElementById('searchInput').value.toLowerCase();
            const rows = document.querySelectorAll('#patientsTable tbody tr');
            rows.forEach(row => {
                const name = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
                const id = row.querySelector('td:nth-child(1)').textContent.toLowerCase();
                if (name.includes(query) || id.includes(query)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }
    </script>
</head>
<body>
    <?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (isset($_SESSION['message'])) {
        echo '<p style="color: green;">' . htmlspecialchars($_SESSION['message']) . '</p>';
        unset($_SESSION['message']);
    }
    if (isset($_SESSION['error'])) {
        echo '<p style="color: red;">' . htmlspecialchars($_SESSION['error']) . '</p>';
        unset($_SESSION['error']);
    }
    ?>
    <h1>Patient Records</h1>
    <input type="text" id="searchInput" oninput="searchPatients()" placeholder="Search by name or ID..." />
    <table id="patientsTable">
        <thead>
            <tr>
            <th>Photo</th>
                <th>Patient ID</th>
                <th>Name</th>
                <th>Gender</th>
                <th>Address</th>
                <th>Date of Birth</th>
                <th>Age</th>
                <th>Phone</th>
                <th>Medical History</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($patients as $patient): ?>
            <tr>
                <td>
                    <?php if (!empty($patient['photo'])): ?>
                        <img src="<?= htmlspecialchars($patient['photo']) ?>" alt="<?= htmlspecialchars($patient['name']) ?>" style="width:60px; height:60px; object-fit:cover; border-radius:6px;" />
                    <?php else: ?>
                        <!-- Use a neutral inline SVG placeholder for patients without a photo -->
                        <img src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='120' height='120' viewBox='0 0 120 120'><rect fill='%23ffffff' width='120' height='120'/><circle cx='60' cy='38' r='20' fill='%2388c2b4' /><rect x='26' y='68' rx='10' ry='10' width='68' height='30' fill='%2388c2b4' /></svg>" alt="No Photo" style="width:60px; height:60px; object-fit:cover; border-radius:6px;" />
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($patient['patient_id'] ?? '') ?></td>
                <td><?= htmlspecialchars($patient['name'] ?? '') ?></td>
                <td><?= htmlspecialchars($patient['gender'] ?? '') ?></td>
                <td><?= htmlspecialchars($patient['address'] ?? '') ?></td>
                <td><?= htmlspecialchars($patient['dob'] ?? '') ?></td>
                <td><?= htmlspecialchars($patient['age'] ?? '') ?></td>
                <td><?= htmlspecialchars($patient['phone'] ?? '') ?></td>
                <td><?= htmlspecialchars($patient['medical_history'] ?? '') ?></td>
                <td>
                    <a href="edit_patient.php?patient_id=<?= htmlspecialchars($patient['patient_id']) ?>" style="margin-right: 10px; font-weight: bold; color: #007bff;">Update</a>
                    <form method="POST" action="delete_patient.php" onsubmit="return confirm('Are you sure you want to delete this patient?');" style="display:inline;">
                        <input type="hidden" name="patient_id" value="<?= htmlspecialchars($patient['patient_id']) ?>" />
                        <button type="submit" style="background-color: #dc3545; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer;">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
<?php
$conn->close();
?>
