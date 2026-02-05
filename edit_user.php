<?php
include 'utils.php';
include 'db_connect.php';

$message = '';

$user_id = intval($_GET['user_id'] ?? 0);
if (!$user_id) {
    die("Invalid user ID.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_post_request();

    $username = sanitize_input($_POST['username']);
    $role_id = intval($_POST['role_id']);

    if (!$username || !$role_id) {
        $message = "❌ Please enter username and select role.";
    } else {
        $stmt = $conn->prepare("UPDATE users SET username = ?, role = (SELECT role_name FROM roles WHERE role_id = ?) WHERE user_id = ?");
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("sii", $username, $role_id, $user_id);
        if ($stmt->execute()) {
            generate_csrf_token();
            $message = "✅ User updated successfully!";

            // Log update
            $current_user_id = $_SESSION['user_id'] ?? null;
            if ($current_user_id) {
                $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, details) VALUES (?, ?, ?)");
                $action = "Updated user";
                $details = "User ID: $user_id, New Username: $username, Role ID: $role_id";
                $log_stmt->bind_param("iss", $current_user_id, $action, $details);
                $log_stmt->execute();
                $log_stmt->close();
            }
        } else {
            $message = "❌ Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Fetch current user and roles
$user_stmt = $conn->prepare("SELECT username, role FROM users WHERE user_id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();
$user_stmt->close();

$roles_result = $conn->query("SELECT role_id, role_name FROM roles ORDER BY role_id ASC");
$roles = [];
if ($roles_result) {
    while ($row = $roles_result->fetch_assoc()) {
        $roles[] = $row;
    }
}

if (!$user) {
    die("User not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Edit User - Hospital Management System</title>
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
                    <li><a href="view_roles.php">Roles</a></li>
                    <li><a href="view_users.php" class="active">Users</a></li>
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
        <h1 style="font-size: 2.5em; margin-bottom: 20px;">Edit User</h1>
        <form action="edit_user.php?user_id=<?= htmlspecialchars($user_id) ?>" method="POST" class="form-card" style="display: flex; flex-direction: column; gap: 20px; font-size: 1.5em;">
            <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>" />
            <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" placeholder="Username" required style="font-size: 1.2em; padding: 6px;" />
            <label for="role_id">Role</label>
            <select name="role_id" id="role_id" required style="font-size: 1.2em; padding: 6px;">
                <option value="" disabled>Select Role</option>
                <?php foreach ($roles as $role): ?>
                    <option value="<?= htmlspecialchars($role['role_id']) ?>" <?= $user['role'] === $role['role_name'] ? 'selected' : '' ?>><?= htmlspecialchars($role['role_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-primary" style="font-size: 1.5em; padding: 12px;">Update User</button>
        </form>
        <a href="view_users.php" class="btn-link" style="display: block; font-size: 1.5em; margin-top: 20px;">Back to Users</a>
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
