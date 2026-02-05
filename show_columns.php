<?php
include 'db_connect.php';

$sql = "SHOW COLUMNS FROM patients";
$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Error fetching columns: " . mysqli_error($conn));
}

echo "<h1>Columns in patients table</h1>";
echo "<ul>";
while ($row = mysqli_fetch_assoc($result)) {
    echo "<li>" . htmlspecialchars($row['Field']) . " - " . htmlspecialchars($row['Type']) . "</li>";
}
echo "</ul>";
?>
