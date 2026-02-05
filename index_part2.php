<div class="feature-card" data-aos="fade-up" data-aos-delay="400">
                <i class="fas fa-file-invoice-dollar fa-3x feature-icon"></i>
                <h3>Billing & Payments</h3>
                <p>Handle billing, payments, and invoices with accuracy.</p>
            </div>
            <div class="feature-card" data-aos="fade-up" data-aos-delay="500">
                <i class="fas fa-file-alt fa-3x feature-icon"></i>
                <h3>Reports & Analytics</h3>
                <p>Generate detailed reports to monitor hospital performance.</p>
            </div>
            <div class="feature-card" data-aos="fade-up" data-aos-delay="600">
                <i class="fas fa-users-cog fa-3x feature-icon"></i>
                <h3>Staff Scheduling</h3>
                <p>Organize staff shifts and schedules effectively.</p>
            </div>
        </div>
    </div>
</section>

<section class="testimonial" data-aos="fade-up">
    <div class="container">
        <blockquote>
            <p>"This hospital management system has transformed the way we operate. Efficient, reliable, and user-friendly!"</p>
            <footer>- Dr. Jane Smith, Chief Medical Officer</footer>
        </blockquote>
    </div>
</section>

<footer class="site-footer">
    <div class="container footer-container">
        <p>&copy; <?= date('Y') ?> Hospital Management System. All rights reserved.</p>
        <p>Contact us: info@hospital.com | +1 234 567 890</p>
    </div>
</footer>

<?php
$page_title = "Hospital Management System";
$page_content = ob_get_clean();
include __DIR__ . '/templates/layout.php';
?>
