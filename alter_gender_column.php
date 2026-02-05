<?php
include 'db_connect.php';

$sql = "ALTER TABLE patients MODIFY COLUMN gender VARCHAR(10)";

if ($conn->query($sql) === TRUE) {
    echo "Column gender altered successfully to VARCHAR(10).";
} else {
    echo "Error altering column: " . $conn->error;
}

$conn->close();
?>
