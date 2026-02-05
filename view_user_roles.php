<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';
include 'utils.php';

$sql = "SELECT ur.user_id, ur.role_id, u.username, r.role_name
        FROM user_roles ur
        JOIN users u ON ur.user_id = u.user_id
        JOIN roles r ON ur.role_id = r.role_id
        ORDER BY u.username ASC";
$result = $conn->query($sql);

$user_roles = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $user_roles[] = $row;
    }
} else {
    die("Error fetching user roles: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>View User Roles - Hospital Management System</title>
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
    <?php if (isset($_GET['message']) && $_GET['message'] === 'deleted'): ?>
        <div style="background-color: #d4edda; color: #155724; padding: 10px; margin-bottom: 20px; border: 1px solid #c3e6cb; border-radius: 4px;">
            User role assignment deleted successfully!
        </div>
    <?php endif; ?>
    <h1>User Roles</h1>
    <a href="add_user_roles.php">Assign New Role</a>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Username</th>
                <th>Role Name</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php $count = 1; foreach ($user_roles as $user_role): ?>
            <tr>
                <td><?= $count++ ?></td>
                <td><?= htmlspecialchars($user_role['username']) ?></td>
                <td><?= htmlspecialchars($user_role['role_name']) ?></td>
                <td>
                    <form method="POST" action="delete_user_role.php" onsubmit="return confirm('Are you sure you want to delete this user role assignment?');" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>" />
                        <input type="hidden" name="user_id" value="<?= htmlspecialchars($user_role['user_id']) ?>" />
                        <input type="hidden" name="role_id" value="<?= htmlspecialchars($user_role['role_id']) ?>" />
                        <button type="submit" class="btn btn-danger" style="background-color: red; border: none; padding: 6px 12px; border-radius: 4px; color: white; cursor: pointer;">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
