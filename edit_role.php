<?php
include 'utils.php';
include 'db_connect.php';

$message = '';

$role_id = intval($_GET['role_id'] ?? 0);
if (!$role_id) {
    die("Invalid role ID.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_post_request();

    $role_name = sanitize_input($_POST['role_name']);

    if (!$role_name) {
        $message = "❌ Please enter a role name.";
    } else {
        $stmt = $conn->prepare("UPDATE roles SET role_name = ? WHERE role_id = ?");
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("si", $role_name, $role_id);
        if ($stmt->execute()) {
            generate_csrf_token();
            $message = "✅ Role updated successfully!";

            // Log update
            $user_id = $_SESSION['user_id'] ?? null;
            if ($user_id) {
                $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, details) VALUES (?, ?, ?)");
                $action = "Updated role";
                $details = "Role ID: $role_id, New Name: $role_name";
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

// Fetch current role
$stmt = $conn->prepare("SELECT role_name FROM roles WHERE role_id = ?");
$stmt->bind_param("i", $role_id);
$stmt->execute();
$result = $stmt->get_result();
$role = $result->fetch_assoc();
$stmt->close();

if (!$role) {
    die("Role not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Edit Role - Hospital Management System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@400;600&display=swap" rel="stylesheet" />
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
                    <li><a href="view_roles.php" class="active">Roles</a></li>
                    <li><a href="view_users.php">Users</a></li>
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
        <h1 style="font-size: 2.5em; margin-bottom: 20px;">Edit Role</h1>
        <form action="edit_role.php?role_id=<?= htmlspecialchars($role_id) ?>" method="POST" class="form-card" style="display: flex; flex-direction: column; gap: 20px; font-size: 1.5em;">
            <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>" />
            <input type="text" name="role_name" value="<?= htmlspecialchars($role['role_name']) ?>" placeholder="Role Name" required style="font-size: 1.2em; padding: 6px;" />
            <button type="submit" class="btn-primary" style="font-size: 1.5em; padding: 12px;">Update Role</button>
        </form>
        <a href="view_roles.php" class="btn-link" style="display: block; font-size: 1.5em; margin-top: 20px;">Back to Roles</a>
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
    </script>
</body>
</html>
