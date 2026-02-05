<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'auth.php';
check_role(['admin', 'inventory']);

include 'db_connect.php';

$message = '';
$item_id = intval($_GET['item_id'] ?? 0);

if ($item_id <= 0) {
    die("Invalid item ID.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_name = trim($_POST['item_name'] ?? '');
    $quantity = intval($_POST['quantity'] ?? 0);
    $unit_price = floatval($_POST['unit_price'] ?? 0);

    if ($item_name === '' || $quantity < 0 || $unit_price < 0) {
        $message = "Please fill in all fields correctly.";
    } else {
        $stmt = $conn->prepare("UPDATE inventory SET item_name = ?, quantity = ?, unit_price = ?, last_updated = NOW() WHERE item_id = ?");
        $stmt->bind_param("sidi", $item_name, $quantity, $unit_price, $item_id);
        if ($stmt->execute()) {
            header("Location: view_inventory.php?message=Item+updated+successfully");
            exit;
        } else {
            $message = "Error updating item: " . $stmt->error;
        }
    }
} else {
    $stmt = $conn->prepare("SELECT item_name, quantity, unit_price FROM inventory WHERE item_id = ?");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $stmt->bind_result($item_name, $quantity, $unit_price);
    if (!$stmt->fetch()) {
        die("Item not found.");
    }
    $stmt->close();
}

ob_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Edit Inventory Item - Hospital Management System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
</head>
<body>
    <h1 style="font-size: 2.5em; margin-bottom: 20px;">Edit Inventory Item</h1>
    <?php if ($message): ?>
        <p style="color: red;"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>
    <form method="POST" action="edit_inventory.php?item_id=<?= $item_id ?>" class="form-card" style="display: flex; flex-direction: column; gap: 20px; font-size: 1.5em;">
        <label for="item_name" style="font-size: 1.2em; margin-bottom: 10px; font-weight: bold;">Item Name:</label>
        <input type="text" id="item_name" name="item_name" value="<?= htmlspecialchars($item_name) ?>" required /><br />
        <label for="quantity" style="font-size: 1.2em; margin-bottom: 10px; font-weight: bold;">Quantity:</label>
        <input type="number" id="quantity" name="quantity" value="<?= htmlspecialchars($quantity) ?>" min="0" required /><br />
        <label for="unit_price" style="font-size: 1.2em; margin-bottom: 10px; font-weight: bold;">Unit Price:</label>
        <input type="number" step="0.01" id="unit_price" name="unit_price" value="<?= htmlspecialchars($unit_price) ?>" min="0" required /><br /><br />
        <button type="submit" class="btn-primary" style="font-size: 1.5em; padding: 12px;">Update Item</button>
    </form>
    <a href="view_inventory.php" class="btn-link" style="display:block; font-size: 1.5em; margin-top: 20px;">Back to Inventory</a>
</body>
</html>

<?php
$page_title = "Edit Inventory Item";
$page_content = ob_get_clean();
include __DIR__ . '/templates/layout.php';
?>
