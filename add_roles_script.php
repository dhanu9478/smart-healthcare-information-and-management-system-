<?php
include 'db_connect.php';

$roles_to_add = ['admin', 'doctor', 'nurse', 'inventory', 'medical_records'];

foreach ($roles_to_add as $role_name) {
    $stmt = $conn->prepare("SELECT role_id FROM roles WHERE role_name = ?");
    $stmt->bind_param("s", $role_name);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows === 0) {
        $stmt_insert = $conn->prepare("INSERT INTO roles (role_name) VALUES (?)");
        $stmt_insert->bind_param("s", $role_name);
        $stmt_insert->execute();
        $stmt_insert->close();
        echo "Added role: $role_name\n";
    } else {
        echo "Role already exists: $role_name\n";
    }
    $stmt->close();
}

$conn->close();
?>
