<?php
include 'utils.php';
include 'db_connect.php';


// Add default roles if not exist
$default_roles = ['admin', 'doctor', 'nurse', 'inventory', 'medical_records'];
foreach ($default_roles as $role_name) {
    $check_stmt = $conn->prepare("SELECT role_id FROM roles WHERE role_name = ?");
    $check_stmt->bind_param("s", $role_name);
    $check_stmt->execute();
    $check_stmt->store_result();
    if ($check_stmt->num_rows === 0) {
        $insert_stmt = $conn->prepare("INSERT INTO roles (role_name) VALUES (?)");
        $insert_stmt->bind_param("s", $role_name);
        $insert_stmt->execute();
        $insert_stmt->close();
    }
    $check_stmt->close();
}

// Fetch users and roles for dropdowns
$users_result = $conn->query("SELECT user_id, username FROM users ORDER BY username ASC");
$users = [];
if ($users_result) {
    while ($row = $users_result->fetch_assoc()) {
        $users[] = $row;
    }
}

$roles_result = $conn->query("SELECT role_id, role_name FROM roles ORDER BY role_id ASC");
$roles = [];
if ($roles_result) {
    while ($row = $roles_result->fetch_assoc()) {
        $roles[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_post_request();

    $user_id = intval($_POST['user_id']);
    $role_id = intval($_POST['role_id']);

    if (!$user_id || !$role_id) {
        $message = "❌ Please select both user and role.";
    } else {
        // Check if the user-role assignment already exists
        $check_stmt = $conn->prepare("SELECT user_id FROM user_roles WHERE user_id = ? AND role_id = ?");
        $check_stmt->bind_param("ii", $user_id, $role_id);
        $check_stmt->execute();
        $check_stmt->store_result();
        if ($check_stmt->num_rows > 0) {
            $message = "❌ This user already has this role assigned.";
        } else {
            $stmt = $conn->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
            if (!$stmt) {
                die("Prepare failed: " . $conn->error);
            }
            $stmt->bind_param("ii", $user_id, $role_id);
            if ($stmt->execute()) {
                generate_csrf_token();
                $message = "✅ User role assigned successfully!";

                // Log user role assignment
                $current_user_id = $_SESSION['user_id'] ?? null;
                if ($current_user_id) {
                    $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, details) VALUES (?, ?, ?)");
                    $action = "Assigned role to user";
                    $details = "User ID: $user_id, Role ID: $role_id";
                    $log_stmt->bind_param("iss", $current_user_id, $action, $details);
                    $log_stmt->execute();
                    $log_stmt->close();
                }
            } else {
                $message = "❌ Error: " . $stmt->error;
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Assign User Role - Hospital Management System</title>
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
                    <li><a href="view_user_roles.php" class="active">User Roles</a></li>
                    <li><a href="view_users.php">Users</a></li>
                    <li><a href="view_roles.php">Roles</a></li>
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
        <h1 style="font-size: 2.5em; margin-bottom: 20px;">Assign User Role</h1>
        <form action="add_user_roles.php" method="POST" class="form-card" style="display: flex; flex-direction: column; gap: 20px; font-size: 1.5em;">
            <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>" />
            <label for="user_id">User</label>
            <select name="user_id" id="user_id" required style="font-size: 1.2em; padding: 6px;">
                <option value="" disabled selected>Select User</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?= htmlspecialchars($user['user_id']) ?>"><?= htmlspecialchars($user['username']) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="role_id">Role</label>
            <select name="role_id" id="role_id" required style="font-size: 1.2em; padding: 6px;">
                <option value="" disabled selected>Select Role</option>
                <?php foreach ($roles as $role): ?>
                    <option value="<?= htmlspecialchars($role['role_id']) ?>"><?= htmlspecialchars($role['role_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-primary" style="font-size: 1.5em; padding: 12px;">Assign Role</button>
        </form>
        <a href="view_user_roles.php" class="btn-link" style="display: block; font-size: 1.5em; margin-top: 20px;">View User Roles</a>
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
