<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'auth.php';
check_role(['admin', 'inventory']);

include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = intval($_POST['item_id'] ?? 0);
    if ($item_id > 0) {
        $stmt = $conn->prepare("DELETE FROM inventory WHERE item_id = ?");
        $stmt->bind_param("i", $item_id);
        if ($stmt->execute()) {
            header("Location: view_inventory.php?message=Item+deleted+successfully");
            exit;
        } else {
            die("Error deleting item: " . $stmt->error);
        }
    } else {
        die("Invalid item ID.");
    }
} else {
    die("Invalid request method.");
}
?>
