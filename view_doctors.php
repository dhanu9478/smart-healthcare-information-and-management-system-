<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';

$doctors_result = $conn->query("SELECT d.doctor_id, d.name, d.specialty, d.phone, d.email, dep.name AS department_name FROM doctors d LEFT JOIN departments dep ON d.department_id = dep.department_id ORDER BY d.doctor_id ASC");
$doctors = [];
if ($doctors_result) {
    while ($row = $doctors_result->fetch_assoc()) {
        $doctors[] = $row;
    }
} else {
    die("Error fetching doctors: " . $conn->error);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Doctors</title>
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
        function searchDoctors() {
            const query = document.getElementById('searchInput').value.toLowerCase();
            const rows = document.querySelectorAll('#doctorsTable tbody tr');
            rows.forEach(row => {
                const name = (row.querySelector('td:nth-child(2)') || {textContent: ''}).textContent.toLowerCase();
                const id = (row.dataset && row.dataset.doctorId ? row.dataset.doctorId.toLowerCase() : '');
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
    <h1>Doctor Records</h1>
    <input type="text" id="searchInput" oninput="searchDoctors()" placeholder="Search by name or ID..." />
    <table id="doctorsTable">
        <thead>
            <tr>
                    <th>No.</th>
                <th>Name</th>
                <th>Specialty</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Department</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php $index = 1; foreach ($doctors as $doctor): ?>
            <tr data-doctor-id="<?= htmlspecialchars($doctor['doctor_id']) ?>">
                <td><?= htmlspecialchars($index++) ?></td>
                <td><?= htmlspecialchars($doctor['name']) ?></td>
                <td><?= htmlspecialchars($doctor['specialty']) ?></td>
                <td><?= htmlspecialchars($doctor['phone'] ?? '') ?></td>
                <td><?= htmlspecialchars($doctor['email'] ?? '') ?></td>
                <td><?= htmlspecialchars($doctor['department_name'] ?? '') ?></td>
                <td>
                    <a href="edit_doctor.php?doctor_id=<?= htmlspecialchars($doctor['doctor_id']) ?>" style="margin-right: 10px; font-weight: bold; color: #007bff;">Update</a>
                    <form method="POST" action="delete_doctor.php" onsubmit="return confirm('Are you sure you want to delete this doctor?');" style="display:inline;">
                        <input type="hidden" name="doctor_id" value="<?= htmlspecialchars($doctor['doctor_id']) ?>" />
                        <button type="submit" style="background-color: #dc3545; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer;">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
