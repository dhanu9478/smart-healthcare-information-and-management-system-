<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'csrf_token.php';
include 'db_connect.php';

$message = '';

// Handle form submission
include 'utils.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_post_request();

    $item_name = sanitize_input($_POST['item_name']);
    $quantity = sanitize_int($_POST['quantity']);
    $unit_price = sanitize_float($_POST['unit_price']);

    if (!$item_name || !$quantity || !$unit_price) {
        $message = "❌ Please fill in all required fields.";
    } else {
        $stmt = $conn->prepare("INSERT INTO inventory (item_name, quantity, unit_price, last_updated) VALUES (?, ?, ?, NOW())");
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("sid", $item_name, $quantity, $unit_price);
        if ($stmt->execute()) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $message = "✅ Inventory item added/updated successfully!";
        } else {
            $message = "❌ Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Fetch existing inventory items
$inventory_result = $conn->query("SELECT item_id, item_name, quantity, unit_price, last_updated FROM inventory ORDER BY last_updated DESC");
$inventory = [];
if ($inventory_result) {
    while ($row = $inventory_result->fetch_assoc()) {
        $inventory[] = $row;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Inventory Management</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="style.css" />
    <style>
        /* Styling and animations similar to previous pages */
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f0f4f8;
            animation: fadeIn 1s ease-in;
        }
        h1 {
            color: #333;
        }
        form {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            animation: slideDown 0.5s ease-out;
        }
        label {
            display: block;
            margin-top: 10px;
            font-weight: bold;
        }
        input, button {
            width: 100%;
            padding: 8px;
            margin-top: 5px;
            border-radius: 4px;
            border: 1px solid #ccc;
            box-sizing: border-box;
            font-size: 14px;
        }
        button {
            background-color: #007bff;
            color: white;
            border: none;
            margin-top: 15px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        button:hover {
            background-color: #0056b3;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            animation: fadeIn 1s ease-in;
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
        @keyframes fadeIn {
            from {opacity: 0;}
            to {opacity: 1;}
        }
        @keyframes slideDown {
            from {transform: translateY(-20px); opacity: 0;}
            to {transform: translateY(0); opacity: 1;}
        }
    </style>
</head>
<body>
    <?php if (!empty($message)) echo "<p>$message</p>"; ?>
    <h1 style="font-size: 2.5em; margin-bottom: 20px;">Inventory Management</h1>
    <form action="add_inventory.php" method="POST" class="form-card" style="display:flex; flex-direction:column; gap:20px; font-size:1.5em;">
        <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>" />
        <label for="item_name" style="font-size:1.2em; margin-bottom:10px; font-weight:bold;">Item Name</label>
        <input type="text" name="item_name" id="item_name" required />
        <label for="quantity" style="font-size:1.2em; margin-bottom:10px; font-weight:bold;">Quantity</label>
        <input type="number" name="quantity" id="quantity" required />
        <label for="unit_price" style="font-size:1.2em; margin-bottom:10px; font-weight:bold;">Unit Price</label>
        <input type="number" step="0.01" name="unit_price" id="unit_price" required />
        <button type="submit" class="btn-primary" style="font-size:1.5em; padding:12px;">Add/Update Item</button>
    </form>

    <h2>Existing Inventory Items</h2>
    <table>
        <thead>
            <tr>
                <th>Item Name</th>
                <th>Quantity</th>
                <th>Unit Price</th>
                <th>Last Updated</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($inventory as $item): ?>
            <tr>
                <td><?= htmlspecialchars($item['item_name']) ?></td>
                <td><?= htmlspecialchars($item['quantity']) ?></td>
                <td><?= htmlspecialchars($item['unit_price']) ?></td>
                <td><?= htmlspecialchars($item['last_updated']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
