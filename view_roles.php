<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';

$roles_result = $conn->query("SELECT role_id, role_name FROM roles ORDER BY role_id ASC");
$roles = [];
if ($roles_result) {
    while ($row = $roles_result->fetch_assoc()) {
        $roles[] = $row;
    }
} else {
    die("Error fetching roles: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>View Roles - Hospital Management System</title>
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
    <h1>Roles</h1>
    <a href="add_roles.php">Add New Role</a>
    <p style="margin-top:10px; color:#666; font-size:0.95rem;">Note: Role ID shows the database primary key and may not be consecutive if roles were deleted; 'No.' column provides a 1..N sequence for display.</p>
    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Role ID</th>
                <th>Role Name</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php $i = 0; foreach ($roles as $role): $i++; ?>
            <tr>
                <td><?= htmlspecialchars($i) ?></td>
                <td><?= htmlspecialchars($role['role_id']) ?></td>
                <td><?= htmlspecialchars($role['role_name']) ?></td>
                <td>
                    <a href="edit_role.php?role_id=<?= htmlspecialchars($role['role_id']) ?>" style="background-color: blue; border: none; padding: 6px 12px; border-radius: 4px; color: white; text-decoration: none; margin-right: 5px;">Edit</a>
                    <form method="POST" action="delete_role.php" onsubmit="return confirm('Are you sure you want to delete this role?');" style="display:inline;">
                        <input type="hidden" name="role_id" value="<?= htmlspecialchars($role['role_id']) ?>" />
                        <button type="submit" class="btn btn-danger" style="background-color: red; border: none; padding: 6px 12px; border-radius: 4px; color: white; cursor: pointer;">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
