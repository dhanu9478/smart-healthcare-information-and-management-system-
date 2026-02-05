<?php
include 'db_connect.php';
include 'utils.php';

// Fetch all registered patients
$stmt = $conn->prepare("SELECT name, gender, address, dob, age, phone, medical_history FROM patients");
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Add Patient - Hospital Management System</title>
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
                    <li><a href="view_patients.php" class="active">Patients</a></li>
                    <li><a href="view_doctors.php">Doctors</a></li>
                    <li><a href="view_appointments.php">Appointments</a></li>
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
<h1 style="font-size: 2.5em; margin-bottom: 20px;">Registered Patients</h1>
        <a href="view_patients.php" class="btn-link" style="display: block; font-size: 1.5em; margin-top: 20px;">View Registered Patients</a>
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
