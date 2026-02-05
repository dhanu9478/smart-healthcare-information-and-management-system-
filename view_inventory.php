<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'auth.php';
check_role(['admin', 'inventory']);

include 'db_connect.php';

$inventory_result = $conn->query("SELECT item_id, item_name, quantity, unit_price, last_updated FROM inventory ORDER BY item_id ASC");
$inventory = [];
if ($inventory_result) {
    while ($row = $inventory_result->fetch_assoc()) {
        $inventory[] = $row;
    }
} else {
    die("Error fetching inventory: " . $conn->error);
}

ob_start();
?>

<h1>Inventory Records</h1>
<input type="text" id="searchInput" oninput="searchInventory()" placeholder="Search by name or ID..." />
<?php if (count($inventory) === 0): ?>
    <p>No inventory items found.</p>
<?php else: ?>
    <table id="inventoryTable" style="width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1); animation: fadeIn 1s ease-in;">
        <thead>
            <tr style="background-color: #007bff; color: white;">
                <th style="padding: 12px; border-bottom: 1px solid #ddd; text-align: left; font-size: 1.2em;">No.</th>
                <th style="padding: 12px; border-bottom: 1px solid #ddd; text-align: left; font-size: 1.2em;">Item ID</th>
                <th style="padding: 12px; border-bottom: 1px solid #ddd; text-align: left; font-size: 1.2em;">Item Name</th>
                <th style="padding: 12px; border-bottom: 1px solid #ddd; text-align: left; font-size: 1.2em;">Quantity</th>
                <th style="padding: 12px; border-bottom: 1px solid #ddd; text-align: left; font-size: 1.2em;">Unit Price</th>
                <th style="padding: 12px; border-bottom: 1px solid #ddd; text-align: left; font-size: 1.2em;">Last Updated</th>
                <th style="padding: 12px; border-bottom: 1px solid #ddd; text-align: left; font-size: 1.2em;">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php $i = 0; foreach ($inventory as $item): $i++; ?>
            <tr style="font-size: 1.2em; border-bottom: 1px solid #ddd;">
                <td style="padding: 12px;"><?= htmlspecialchars($i) ?></td>
                <td style="padding: 12px;"><?= htmlspecialchars($item['item_id']) ?></td>
                <td style="padding: 12px;"><?= htmlspecialchars($item['item_name']) ?></td>
                <td style="padding: 12px;"><?= htmlspecialchars($item['quantity']) ?></td>
                <td style="padding: 12px;"><?= htmlspecialchars($item['unit_price']) ?></td>
                <td style="padding: 12px;"><?= htmlspecialchars($item['last_updated']) ?></td>
                <td style="padding: 12px;">
                    <a href="edit_inventory.php?item_id=<?= htmlspecialchars($item['item_id']) ?>" class="action-link" style="margin-right: 10px; font-weight: bold; color: #007bff; text-decoration: none;">Update</a>
                    <form action="delete_inventory.php" method="POST" class="delete-form" onsubmit="return confirm('Are you sure you want to delete this item?');" style="display: inline;">
                        <input type="hidden" name="item_id" value="<?= htmlspecialchars($item['item_id']) ?>" />
                        <button type="submit" class="delete-button" style="background-color: #dc3545; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer;">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<a href="add_inventory.php" class="btn-link" style="display: inline-block; margin-top: 10px;">Add New Inventory Item</a>
<script>
    function searchInventory() {
        const query = document.getElementById('searchInput').value.toLowerCase();
        const rows = document.querySelectorAll('#inventoryTable tbody tr');
        rows.forEach(row => {
            const name = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
            const id = row.querySelector('td:nth-child(1)').textContent.toLowerCase();
            if (name.includes(query) || id.includes(query)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
</script>

<?php
$page_title = "Inventory Management";
$page_content = ob_get_clean();
include __DIR__ . '/templates/layout.php';
?>
