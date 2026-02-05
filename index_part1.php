<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'] ?? '';

ob_start();
?>

<section class="hero" id="hero">
    <div class="container hero-grid" data-aos="fade-up">
        <div class="hero-text">
            <h1>Welcome to Our Hospital Management System</h1>
            <p>Efficiently manage patients, doctors, appointments, billing, and more with our intuitive platform.</p>
            <a href="#features" class="btn btn-primary">Explore Features</a>
        </div>
        <div class="hero-image" aria-hidden="true">
            <img src="/assets/hospital_header.jpg" alt="Hospital illustration" />
        </div>
    </div>
</section>

<section class="features" id="features">
    <div class="container">
        <h2 class="section-title" data-aos="fade-up">Key Features</h2>
        <div class="feature-cards">
            <div class="feature-card" data-aos="fade-up" data-aos-delay="100">
                <i class="fas fa-user-injured fa-3x feature-icon"></i>
                <h3>Patient Management</h3>
                <p>Register, update, and track patient information with ease.</p>
            </div>
            <div class="feature-card" data-aos="fade-up" data-aos-delay="200">
                <i class="fas fa-user-md fa-3x feature-icon"></i>
                <h3>Doctor Management</h3>
                <p>Manage doctor profiles, specialties, and schedules efficiently.</p>
            </div>
            <div class="feature-card" data-aos="fade-up" data-aos-delay="300">
                <i class="fas fa-calendar-check fa-3x feature-icon"></i>
                <h3>Appointment Scheduling</h3>
                <p>Schedule and manage appointments seamlessly.</p>
            </div>
