<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';
include 'utils.php';

// Users data
$users = [
    ['username' => 'dhanush R', 'password' => 'Dhanush@123', 'role' => 'admin'],
    ['username' => 'ronith', 'password' => 'Ronith@456', 'role' => 'doctor'],
    ['username' => 'yogesh', 'password' => 'Yogesh@789', 'role' => 'nurse'],
];

foreach ($users as $user) {
    $username = sanitize_input($user['username']);
    $password = $user['password'];
    $role = sanitize_input($user['role']);

    // Validate strong password
    if (!validate_strong_password($password)) {
        echo "Error: Password for $username does not meet strength requirements (min 8 chars, uppercase, lowercase, number, symbol).<br>";
        continue;
    }

    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // Check if user already exists
    $check_stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    $check_stmt->store_result();
    if ($check_stmt->num_rows > 0) {
        echo "User $username already exists. Skipping.<br>";
        $check_stmt->close();
        continue;
    }
    $check_stmt->close();

    $stmt = $conn->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    $stmt->bind_param("sss", $username, $password_hash, $role);

    if ($stmt->execute()) {
        echo "User $username added successfully.<br>";
        // Log the action
        log_user_action("Added user", "Username: $username, Role: $role");
    } else {
        echo "Error adding user $username: " . $stmt->error . "<br>";
    }
    $stmt->close();
}
?>
