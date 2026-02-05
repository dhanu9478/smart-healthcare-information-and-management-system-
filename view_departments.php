<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';

$departments_result = $conn->query("SELECT department_id, name FROM departments ORDER BY department_id ASC");
$departments = [];
if ($departments_result) {
    while ($row = $departments_result->fetch_assoc()) {
        $departments[] = $row;
    }
} else {
    die("Error fetching departments: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>View Departments - Hospital Management System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f0f4f8;
        }
        h1 {
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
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
    </style>
</head>
<body>
    <h1>Departments</h1>
    <a href="add_departments.php">Add New Department</a>
    <table>
        <thead>
            <tr>
                <th>Department ID</th>
                <th>Name</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($departments as $department): ?>
            <tr>
                <td><?= htmlspecialchars($department['department_id']) ?></td>
                <td><?= htmlspecialchars($department['name']) ?></td>
                <td>
                    <form method="POST" action="delete_department.php" onsubmit="return confirm('Are you sure you want to delete this department?');" style="display:inline;">
                        <input type="hidden" name="department_id" value="<?= htmlspecialchars($department['department_id']) ?>" />
                        <button type="submit" class="btn btn-danger" style="background-color: red; border: none; padding: 6px 12px; border-radius: 4px; color: white; cursor: pointer;">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
