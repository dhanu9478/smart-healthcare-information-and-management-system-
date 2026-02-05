<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';

$json_data = file_get_contents('patients.json');
$patients = json_decode($json_data, true);

if (!$patients) {
    die("Failed to decode patients.json");
}

$inserted = 0;
foreach ($patients as $patient) {
    $patient_id = intval($patient['patient_id']);
    $name = $conn->real_escape_string($patient['name']);
    $age = intval($patient['age']);
    $gender = $conn->real_escape_string($patient['gender']);
    $address = $conn->real_escape_string($patient['address']);
    $phone = $conn->real_escape_string($patient['phone']);

    // Check if patient already exists
    $check_query = "SELECT patient_id FROM patients WHERE patient_id = $patient_id";
    $check_result = $conn->query($check_query);
    if ($check_result && $check_result->num_rows > 0) {
        continue; // Skip existing patient
    }

    $insert_query = "INSERT INTO patients (patient_id, name, age, gender, address, phone) VALUES ($patient_id, '$name', $age, '$gender', '$address', '$phone')";
    if ($conn->query($insert_query) === TRUE) {
        $inserted++;
    } else {
        echo "Error inserting patient ID $patient_id: " . $conn->error . "<br>";
    }
}

echo "Import completed. $inserted patients inserted.";
?>
